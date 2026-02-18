<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create database tables for cache values and distributed cache locks.
     *
     * Why: when Laravel's cache driver is configured for database, these tables provide durable
     * shared cache state and lock coordination across processes.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            // Cache key is unique identity for each cached value.
            $table->string('key')->primary();
            // Serialized value payload.
            $table->mediumText('value');
            // Expiration timestamp (epoch seconds) used for invalidation queries.
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            // Lock key names the protected critical section.
            $table->string('key')->primary();
            // Owner token identifies lock holder.
            $table->string('owner');
            // Expiration enables dead-lock recovery when owners disappear.
            $table->integer('expiration')->index();
        });
    }

    /**
     * Remove cache infrastructure tables on rollback.
     *
     * Why: keeps schema reversible and avoids orphaned framework tables in test/dev cycles.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
