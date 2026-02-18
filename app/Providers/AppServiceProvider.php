<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register container bindings for application services.
     *
     * Why: retained as the central extension point for future service bindings.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap application services after all providers are registered.
     *
     * Why: retained as the central extension point for future boot-time hooks, even though this
     * project currently has no runtime boot logic.
     */
    public function boot(): void
    {
        //
    }
}
