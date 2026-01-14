<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Response;

class ToastServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->registerRedirectMacros();
    }

    /**
     * Register redirect response macros for toast notifications.
     */
    protected function registerRedirectMacros(): void
    {
        // Generic withToast macro
        Response::macro('withToast', function (string $type, string $message, ?string $title = null, ?int $timeout = null) {
            toast()->add($type, $message, $title, $timeout);

            return $this;
        });

        // Success toast macro
        Response::macro('withToastSuccess', function (string $message, ?string $title = null, ?int $timeout = null) {
            toast()->success($message, $title, $timeout);

            return $this;
        });

        // Error toast macro
        Response::macro('withToastError', function (string $message, ?string $title = null, ?int $timeout = null) {
            toast()->error($message, $title, $timeout);

            return $this;
        });

        // Warning toast macro
        Response::macro('withToastWarning', function (string $message, ?string $title = null, ?int $timeout = null) {
            toast()->warning($message, $title, $timeout);

            return $this;
        });

        // Info toast macro
        Response::macro('withToastInfo', function (string $message, ?string $title = null, ?int $timeout = null) {
            toast()->info($message, $title, $timeout);

            return $this;
        });
    }
}
