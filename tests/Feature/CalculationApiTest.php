<?php

namespace Tests\Feature;

use App\Models\Calculation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CalculationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_and_lists_only_current_session_calculations(): void
    {
        $sessionId = str_repeat('S', 40);

        $foreign = Calculation::query()->create([
            'session_id' => str_repeat('A', 40),
            'expression' => '9 + 9',
            'result' => '18',
        ]);

        $stored = $this->requestForSession('POST', '/api/calculations', $sessionId, [
            'expression' => '0.1 + 0.2',
            'result' => '0.3',
        ]);

        $stored->assertCreated()
            ->assertJsonPath('data.expression', '0.1 + 0.2')
            ->assertJsonPath('data.result', '0.3');

        $listing = $this->requestForSession('GET', '/api/calculations', $sessionId);

        $listing->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $stored->json('data.id'))
            ->assertJsonMissing(['id' => $foreign->id]);
    }

    public function test_it_stores_precomputed_complex_expression_chains(): void
    {
        $sessionId = str_repeat('Q', 40);
        $expression = 'sqrt((((9*9)/12)+(13-4))*2)^2';

        $response = $this->requestForSession('POST', '/api/calculations', $sessionId, [
            'expression' => $expression,
            'result' => '31.5',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.expression', $expression)
            ->assertJsonPath('data.result', '31.5');
    }

    public function test_it_lists_calculations_in_newest_first_order(): void
    {
        $sessionId = str_repeat('O', 40);

        $first = $this->requestForSession('POST', '/api/calculations', $sessionId, [
            'expression' => '1 + 1',
            'result' => '2',
        ]);

        $second = $this->requestForSession('POST', '/api/calculations', $sessionId, [
            'expression' => '2 + 2',
            'result' => '4',
        ]);

        $listing = $this->requestForSession('GET', '/api/calculations', $sessionId);

        $listing->assertOk()
            ->assertJsonPath('data.0.id', $second->json('data.id'))
            ->assertJsonPath('data.1.id', $first->json('data.id'));
    }

    public function test_it_requires_result_for_storage_requests(): void
    {
        $response = $this->postJson('/api/calculations', [
            'expression' => '1 + foo(2)',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['result']);
    }

    public function test_it_rejects_non_numeric_results(): void
    {
        $response = $this->postJson('/api/calculations', [
            'expression' => '1 + 2',
            'result' => 'NaN',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['result']);
    }

    public function test_it_rejects_results_that_do_not_match_the_expression(): void
    {
        $response = $this->postJson('/api/calculations', [
            'expression' => '2 + 2',
            'result' => '5',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['result']);
    }

    public function test_it_rejects_unverifiable_expressions(): void
    {
        $response = $this->postJson('/api/calculations', [
            'expression' => 'foo(2)',
            'result' => '2',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['result']);
    }

    public function test_it_deletes_a_calculation_for_the_current_session(): void
    {
        $sessionId = str_repeat('T', 40);

        $owned = Calculation::query()->create([
            'session_id' => $sessionId,
            'expression' => '2 + 2',
            'result' => '4',
        ]);

        $this->requestForSession('DELETE', "/api/calculations/{$owned->id}", $sessionId)
            ->assertNoContent();

        $this->assertSoftDeleted('calculations', [
            'id' => $owned->id,
        ]);
    }

    public function test_it_returns_not_found_for_deleting_another_session_calculation(): void
    {
        $foreign = Calculation::query()->create([
            'session_id' => str_repeat('B', 40),
            'expression' => '8 + 1',
            'result' => '9',
        ]);

        $this->deleteJson("/api/calculations/{$foreign->id}")
            ->assertNotFound();
    }

    public function test_it_clears_only_current_session_calculations(): void
    {
        $sessionId = str_repeat('U', 40);

        $firstOwned = Calculation::query()->create([
            'session_id' => $sessionId,
            'expression' => '1 + 1',
            'result' => '2',
        ]);

        $secondOwned = Calculation::query()->create([
            'session_id' => $sessionId,
            'expression' => '2 + 2',
            'result' => '4',
        ]);

        $foreign = Calculation::query()->create([
            'session_id' => str_repeat('C', 40),
            'expression' => '3 + 3',
            'result' => '6',
        ]);

        $response = $this->requestForSession('DELETE', '/api/calculations', $sessionId);

        $response->assertNoContent();

        $this->assertSoftDeleted('calculations', [
            'id' => $firstOwned->id,
        ]);
        $this->assertSoftDeleted('calculations', [
            'id' => $secondOwned->id,
        ]);
        $this->assertDatabaseHas('calculations', [
            'id' => $foreign->id,
            'deleted_at' => null,
        ]);
    }

    /**
     * Issue a JSON request with a fixed session ID for deterministic session scoping tests.
     *
     * @param  array<string, mixed>  $data
     */
    private function requestForSession(string $method, string $uri, string $sessionId, array $data = []): TestResponse
    {
        $this->app['session']->setId($sessionId);
        $this->app['session']->start();

        return $this->withCredentials()
            ->withCookie(config('session.cookie'), $sessionId)
            ->json($method, $uri, $data);
    }
}
