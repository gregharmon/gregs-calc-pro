<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add soft delete support to calculator history rows.
     *
     * Why: soft deletes let "clear" and item deletes behave like hard removes for the UI while
     * preserving data for potential recovery, auditing, or diagnostics.
     * Example: deleting row `id=10` sets `deleted_at` instead of physically removing the row.
     */
    public function up(): void
    {
        Schema::table('calculations', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    /**
     * Remove soft delete support from the calculations table.
     *
     * Why: rollback restores the exact prior schema shape when this migration is reverted.
     * Example: after rollback, `deleted_at` no longer exists and deletes are hard deletes again.
     */
    public function down(): void
    {
        Schema::table('calculations', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
