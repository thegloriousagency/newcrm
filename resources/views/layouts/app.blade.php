<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="flex h-screen">
            <!-- Sidebar Navigation -->
            <livewire:layout.sidebar />

            <!-- Main Content Area -->
            <div class="flex-1 overflow-auto ml-[60px]">
                <x-app-header />
                <!-- Page Content -->
                <main>
                    <div class="page-shell py-6">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        <!-- Toast Notification Container -->
        <x-toast-container />

        @stack('scripts')
    </body>
</html>
