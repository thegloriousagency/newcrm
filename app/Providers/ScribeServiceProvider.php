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
        // Scribe automatically registers routes in newer versions
        // No need for manual route registration
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }
}