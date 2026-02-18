<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCalculationRequest;
use App\Http\Resources\CalculationResource;
use App\Models\Calculation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CalculationController extends Controller
{
    /**
     * Return the current session's calculation history as API resources.
     *
     * Why: the frontend identifies users by session for this anonymous calculator, so every
     * read must be scoped to the active session to prevent cross-session data exposure.
     * Example: session "abc" can receive its own rows like [15, 14], but never row 13 that
     * belongs to session "xyz".
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return CalculationResource::collection(
            Calculation::query()
                ->where('session_id', $request->session()->getId())
                ->latest('id')
                ->get()
        );
    }

    /**
     * Validate and persist a new calculation for the active session.
     *
     * Why: the frontend evaluates expressions, so the API only stores already-computed records.
     * Example: payload `{ expression: "2 + 2", result: "4" }` returns HTTP 201 with a history row.
     */
    public function store(StoreCalculationRequest $request): JsonResponse
    {
        $calculation = Calculation::query()->create([
            'session_id' => $request->session()->getId(),
            'expression' => trim($request->string('expression')->toString()),
            'result' => trim($request->string('result')->toString()),
        ]);

        // A successful creation should return a resource payload plus explicit 201 Created semantics.
        return CalculationResource::make($calculation)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Delete one calculation entry owned by the current session.
     *
     * Why: destructive operations rely on session-scoped route binding so a guessed ID from
     * another session cannot be removed.
     * Example: deleting your own `id=42` returns 204; requesting `id=42` from a different
     * session resolves as 404 instead of deleting foreign data.
     */
    public function destroy(Calculation $calculation): Response
    {
        $calculation->delete();

        // 204 keeps the response minimal for an idempotent delete endpoint.
        return response()->noContent();
    }

    /**
     * Bulk-delete all calculations associated with the current session.
     *
     * Why: provides a one-call "clear history" endpoint for UX simplicity without requiring
     * the client to iterate through every row.
     * Example: if the session has 8 rows, one DELETE call removes all 8; a call from another
     * session only affects that other session's rows.
     */
    public function clear(Request $request): Response
    {
        Calculation::query()
            ->where('session_id', $request->session()->getId())
            ->delete();

        return response()->noContent();
    }
}
