<x-app-layout>
    <div class="space-y-6">
        <!-- Welcome Banner -->
        <div class="mb-2">
            <p class="text-sm text-gray-500">{{ now()->format('l, F jS') }}</p>
            <h1 class="text-2xl font-bold text-gray-900">
                @php
                    $hour = now()->hour;
                    if ($hour < 12) {
                        $greeting = 'Good morning';
                    } elseif ($hour < 17) {
                        $greeting = 'Good afternoon';
                    } else {
                        $greeting = 'Good evening';
                    }
                @endphp
                {{ $greeting }}, {{ auth()->user()->name }}.
            </h1>
        </div>

        <livewire:dashboard.stats />
        <livewire:dashboard.financial-summary />
        <livewire:dashboard.recent-activities />
    </div>
</x-app-layout>