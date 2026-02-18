<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create core authentication/session tables used by Laravel.
     *
     * Why: these baseline tables power user auth, password reset flow, and database-backed
     * session storage, even if all features are not actively used yet.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            // Primary user identity.
            $table->id();
            // Display name used across auth-aware surfaces.
            $table->string('name');
            // Login identifier; unique to prevent account collisions.
            $table->string('email')->unique();
            // Null until email verification occurs.
            $table->timestamp('email_verified_at')->nullable();
            // Stores framework-managed hashed password.
            $table->string('password');
            // Persistent login token for "remember me" sessions.
            $table->rememberToken();
            // Record lifecycle timestamps.
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            // Email is key so each account holds at most one active token row.
            $table->string('email')->primary();
            $table->string('token');
            // Allows expiration logic in reset workflows.
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            // Session identifier written by Laravel's session system.
            $table->string('id')->primary();
            // Optional linkage to an authenticated user.
            $table->foreignId('user_id')->nullable()->index();
            // Stored metadata supports security/auditing tools.
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            // Serialized session state.
            $table->longText('payload');
            // Indexed epoch for session expiry/pruning queries.
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Drop auth/session tables in reverse feature order.
     *
     * Why: rollback should remove all objects introduced by up() for clean environment resets.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
