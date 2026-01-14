<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased text-gray-900">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <!-- Form Section (Left) -->
        <div class="flex flex-col justify-center py-12 px-6 lg:px-20 xl:px-24 bg-white">
            <div class="w-full max-w-sm mx-auto lg:w-96">
                <!-- Mobile Logo (visible only on small screens) -->
                <div class="lg:hidden flex mb-6">
                    <x-application-logo class="w-10 h-10 fill-current text-indigo-600" />
                </div>

                <!-- Desktop Logo (visible on large screens at top of form area) -->
                <div class="hidden lg:flex mb-10">
                    <x-application-logo class="w-12 h-12 fill-current text-indigo-600" />
                </div>

                <div>
                    {{ $slot }}
                </div>

                <p class="mt-8 text-xs text-slate-500">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Laravel') }}. All rights reserved.
                </p>
            </div>
        </div>

        <!-- Preview Section (Right) -->
        <div class="relative hidden lg:flex flex-col items-center justify-center overflow-hidden"
            style="background: linear-gradient(135deg, #f8f9fc 0%, #e8e6f2 50%, #d4e4f7 100%);">
            <!-- Floating Dashboard Preview -->
            <div class="relative z-10 p-8">
                <img src="/images/dashboard_preview.png" class="max-w-lg xl:max-w-xl rounded-xl shadow-2xl"
                    alt="CRM Dashboard Preview">
            </div>
        </div>
    </div>
</body>

</html>