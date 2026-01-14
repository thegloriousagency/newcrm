<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Invoice PDF Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration controls the invoice PDF generation system.
    | Three deployment modes are supported: local, shared, and vps.
    |
    | Local: PDF generation enabled, synchronous processing
    | Shared: PDF generation disabled for shared hosting environments
    | VPS: PDF generation enabled, queued processing
    |
    */

    /*
    |--------------------------------------------------------------------------
    | PDF Generation Enabled
    |--------------------------------------------------------------------------
    |
    | Whether PDF generation is available. This should be set to false in
    | shared hosting environments where Chromium is not available.
    |
    */
    'enabled' => env('INVOICE_PDF_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Deployment Mode
    |--------------------------------------------------------------------------
    |
    | The operational mode for PDF generation:
    | - 'local': Synchronous generation for development
    | - 'shared': PDF generation disabled
    | - 'vps': Queued generation for production
    |
    */
    'mode' => env('INVOICE_PDF_MODE', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Storage Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk where PDF artifacts should be stored.
    | Recommended to use 'private' disk for security.
    |
    */
    'disk' => env('INVOICE_PDF_DISK', 'private'),

    /*
    |--------------------------------------------------------------------------
    | Queue for PDF Generation
    |--------------------------------------------------------------------------
    |
    | The queue name to use for PDF generation jobs in vps mode.
    |
    */
    'queue' => env('INVOICE_PDF_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Generation Timeout
    |--------------------------------------------------------------------------
    |
    | Maximum time in seconds to wait for PDF generation.
    |
    */
    'timeout' => env('INVOICE_PDF_TIMEOUT', 60),

    /*
    |--------------------------------------------------------------------------
    | PDF Settings
    |--------------------------------------------------------------------------
    |
    | Technical settings for PDF generation via Chromium.
    |
    */
    'pdf' => [
        'format' => 'A4',
        'orientation' => 'portrait',
        'margins' => [
            'top' => 20,
            'right' => 20,
            'bottom' => 20,
            'left' => 20,
        ],
        'header' => null,
        'footer' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Browser Settings
    |--------------------------------------------------------------------------
    |
    | Settings for the Chromium browser instance.
    |
    */
    'browser' => [
        'no_sandbox' => env('INVOICE_PDF_NO_SANDBOX', false),
        'disable_gpu' => env('INVOICE_PDF_DISABLE_GPU', false),
        'timeout' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Path Templates
    |--------------------------------------------------------------------------
    |
    | Template for storing PDF files in the filesystem.
    |
    */
    'path_template' => 'invoices/{billing_profile_id}/{year}/{invoice_number}/v{version}.pdf',
];