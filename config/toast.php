<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Toast Timeout
    |--------------------------------------------------------------------------
    |
    | This value determines the default timeout (in milliseconds) for toast
    | notifications before they automatically dismiss. Users can still hover
    | over toasts to pause the timer.
    |
    */

    'default_timeout' => env('TOAST_TIMEOUT', 5000),

    /*
    |--------------------------------------------------------------------------
    | Maximum Visible Toasts
    |--------------------------------------------------------------------------
    |
    | This value determines the maximum number of toast notifications that
    | can be visible at the same time. Older toasts will be automatically
    | dismissed when this limit is reached.
    |
    */

    'max_visible' => env('TOAST_MAX_VISIBLE', 5),

    /*
    |--------------------------------------------------------------------------
    | Toast Position
    |--------------------------------------------------------------------------
    |
    | This value determines where toast notifications appear on the screen.
    | Supported: "bottom-left", "bottom-right", "top-left", "top-right"
    |
    */

    'position' => env('TOAST_POSITION', 'bottom-left'),

];
