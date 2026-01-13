<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ScribeServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register the documentation route
        if (config('app.env') === 'local' || config('app.env') === 'documentation') {
            \Knuckles\Scribe\Scribe::registerRoutes();
        }
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }
}