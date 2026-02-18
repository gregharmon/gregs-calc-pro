<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the calculations table used for per-session calculator history.
     *
     * Why: expressions and results need durable storage so history survives page reloads while
     * still being isolated by anonymous session identifier.
     */
    public function up(): void
    {
        Schema::create('calculations', function (Blueprint $table): void {
            // Surrogate key keeps deletes/lookups simple and efficient.
            $table->id();
            // Session ID is the ownership boundary for anonymous users.
            $table->string('session_id')->index();
            // Raw user-entered expression is persisted for history rendering.
            $table->string('expression', 255);
            // Result is stored as a normalized string for deterministic display.
            $table->string('result');
            // Audit timestamps support ordering and future troubleshooting.
            $table->timestamps();
        });
    }

    /**
     * Drop the calculations table to fully roll back this feature.
     *
     * Why: rollback should cleanly remove all schema artifacts introduced in up().
     */
    public function down(): void
    {
        Schema::dropIfExists('calculations');
    }
};
