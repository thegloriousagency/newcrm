<?php

use App\Services\ToastService;

if (! function_exists('toast')) {
    /**
     * Get the ToastService instance for displaying toast notifications.
     *
     * @return \App\Services\ToastService
     */
    function toast(): ToastService
    {
        return app(ToastService::class);
    }
}
