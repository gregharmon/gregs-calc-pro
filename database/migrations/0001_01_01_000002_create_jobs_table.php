<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create queue/job persistence tables for database-backed queueing.
     *
     * Why: these tables allow queued work, batch orchestration, and failed-job diagnostics when
     * infrastructure relies on Laravel's database queue driver.
     */
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            // Internal queue job identifier.
            $table->id();
            // Queue name to route workers to the correct workload.
            $table->string('queue')->index();
            // Serialized command payload and metadata.
            $table->longText('payload');
            // Retry count for backoff/failure logic.
            $table->unsignedTinyInteger('attempts');
            // Reservation timestamp while worker is processing.
            $table->unsignedInteger('reserved_at')->nullable();
            // Earliest timestamp job may be processed.
            $table->unsignedInteger('available_at');
            // Creation timestamp stored as epoch seconds.
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            // Batch UUID from dispatcher.
            $table->string('id')->primary();
            $table->string('name');
            // Aggregate counters used to track batch progress.
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            // Failed job IDs retained for reporting/retry tools.
            $table->longText('failed_job_ids');
            // Serialized batch options/settings.
            $table->mediumText('options')->nullable();
            // Cancellation and lifecycle timestamps (epoch seconds).
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            // Internal row ID for failed job records.
            $table->id();
            // UUID allows de-duplication/correlation across systems.
            $table->string('uuid')->unique();
            // Transport/queue context plus serialized payload and exception stack.
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            // Failure moment for triage and cleanup tooling.
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    /**
     * Drop queue tables to roll back database queue support.
     *
     * Why: complete reversibility is important for ephemeral test environments and local resets.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};
