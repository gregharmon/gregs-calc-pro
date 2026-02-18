<?php

use App\Http\Controllers\CalculationController;
use App\Models\Calculation;
use Illuminate\Support\Facades\Route;

// Serve the SPA/landing view; API interactions happen under the /api prefix below.
Route::get('/', function () {
    return view('welcome');
});

/**
 * Resolve {calculation} route parameters only within the active session.
 *
 * Why: default implicit binding would resolve by ID globally, which could expose existence of
 * other sessions' records. This custom binder enforces 404 outside current session ownership.
 * Example: `/api/calculations/25` succeeds when row 25 belongs to the current session, but the
 * same URL resolves as 404 when row 25 belongs to a different session.
 */
Route::bind('calculation', function (string $value): Calculation {
    // Keep implicit binding session-scoped so IDs from other sessions resolve as 404.
    return Calculation::query()
        ->whereKey($value)
        ->where('session_id', session()->getId())
        ->firstOrFail();
});

// Group calculator API endpoints under a stable prefix to keep transport concerns centralized.
Route::prefix('api')->group(function (): void {
    // Read current session history.
    Route::get('/calculations', [CalculationController::class, 'index']);
    // Create and evaluate a new expression.
    Route::post('/calculations', [CalculationController::class, 'store']);
    // Delete one history item (session scoped by route binder + service check).
    Route::delete('/calculations/{calculation}', [CalculationController::class, 'destroy']);
    // Clear all history items for current session.
    Route::delete('/calculations', [CalculationController::class, 'clear']);
});
