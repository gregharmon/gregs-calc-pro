<?php

namespace App\Http\Requests;

use Closure;
use NXP\MathExecutor;
use Throwable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCalculationRequest extends FormRequest
{
    /**
     * Allow all callers to submit calculations.
     *
     * Why: this calculator is intentionally anonymous/session-based, so endpoint access is
     * controlled by validation and session scoping rather than user authentication.
     * Example: guest browser sessions may submit expressions, but invalid expressions still fail
     * validation with 422.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define input constraints for already-evaluated calculator payloads.
     *
     * Why: the frontend performs evaluation, and the API verifies submitted accuracy before
     * storing result history.
     * Examples:
     * - Accepted: `{ expression: "2 + 3", result: "5" }`
     * - Rejected: `{ expression: "", result: "5" }`, `{ expression: "2+3", result: "NaN" }`,
     *   `{ expression: "2+2", result: "5" }`
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'expression' => [
                'required',
                'string',
                'max:255',
            ],
            'result' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! is_numeric($value) || ! is_finite((float) $value)) {
                        $fail("The {$attribute} must be a finite number.");

                        return;
                    }

                    $expression = $this->input('expression');
                    if (! is_string($expression) || trim($expression) === '') {
                        return;
                    }

                    try {
                        $evaluated = (new MathExecutor())->execute($expression);
                    } catch (Throwable) {
                        $fail('The expression could not be evaluated for verification.');

                        return;
                    }

                    if (! is_numeric($evaluated) || ! is_finite((float) $evaluated)) {
                        $fail('The expression produced a non-finite result.');

                        return;
                    }

                    $normalizedSubmitted = $this->normalizeNumericString((float) $value);
                    $normalizedEvaluated = $this->normalizeNumericString((float) $evaluated);

                    if ($normalizedSubmitted !== $normalizedEvaluated) {
                        $fail('The result does not match the expression.');
                    }
                },
            ],
        ];
    }

    /**
     * Provide stable, user-friendly messages for key rule failures.
     *
     * Why: these messages keep API validation responses predictable for frontend handling.
     * Example: missing `result` always maps to one consistent string.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'result.required' => 'A calculation result is required.',
        ];
    }

    /**
     * Return Laravel validation failures as JSON for API consumers.
     *
     * Why: default FormRequest behavior redirects for web forms; this endpoint is API-first, so
     * it should always emit machine-readable 422 payloads.
     * Example: clients receive `{ "message": "...", "errors": { "result": [...] } }`
     * instead of an HTML redirect response.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    private function normalizeNumericString(float $value): string
    {
        $value = abs($value) < 1e-12 ? 0.0 : $value;
        $formatted = sprintf('%.12F', $value);

        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
    }
}
