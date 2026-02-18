<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CalculationResource extends JsonResource
{
    /**
     * Transform a Calculation model into the API response contract.
     *
     * Why: resources isolate serialization concerns from models/controllers and guarantee that
     * clients receive a stable field shape regardless of internal model changes.
     * Example: a model with `created_at` as DateTime becomes ISO-8601 text like
     * `"2026-02-18T09:00:00Z"` rather than framework-specific date serialization.
     *
     * @return array<string, int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expression' => $this->expression,
            'result' => $this->result,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
