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
                    @if (session('message'))
                        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3000)" x-show="show" class="page-shell pt-6">
                            <div class="rounded-md bg-green-50 p-4 text-sm text-green-700 border border-green-200">
                                {{ session('message') }}
                            </div>
                        </div>
                    @endif
                    @if (session('error'))
                        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3000)" x-show="show" class="page-shell pt-6">
                            <div class="rounded-md bg-red-50 p-4 text-sm text-red-700 border border-red-200">
                                {{ session('error') }}
                            </div>
                        </div>
                    @endif
                    <div class="page-shell py-6">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
