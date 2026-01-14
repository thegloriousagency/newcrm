<div class="bg-white border-b border-gray-200 sticky top-0 z-30">
    <div class="px-10 py-3 flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            @if (!empty($breadcrumbs))
                <nav class="text-sm text-gray-500 flex items-center gap-2">
                    @foreach ($breadcrumbs as $crumb)
                        @if (!empty($crumb['url']))
                            <a href="{{ $crumb['url'] }}" class="hover:text-gray-700">{{ $crumb['label'] }}</a>
                            <span class="text-gray-300">/</span>
                        @else
                            <span class="text-gray-900 font-medium truncate">{{ $crumb['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            @elseif ($title)
                <h1 class="text-xl font-semibold text-gray-900">{{ $title }}</h1>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <livewire:settings.reporting-currency-switcher />
            <livewire:search.global-search-palette />

            <a href="{{ route('activities.index') }}"
                class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white p-2 text-gray-600 shadow-sm transition hover:bg-gray-50"
                aria-label="Activities">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </a>

            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" @keydown.escape.window="open = false"
                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white p-2 text-gray-600 shadow-sm transition hover:bg-gray-50"
                    aria-label="Create" aria-haspopup="true" :aria-expanded="open">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </button>

                <div x-show="open" x-transition @click.outside="open = false"
                    class="absolute right-0 mt-2 w-40 rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5 z-20">
                    <div class="py-1 text-sm text-gray-700">
                        <a href="{{ route('tasks.create') }}" class="block px-4 py-2 hover:bg-gray-100"
                            wire:navigate>New Task</a>
                        <a href="{{ route('clients.create') }}" class="block px-4 py-2 hover:bg-gray-100"
                            wire:navigate>New Client</a>
                        <a href="{{ route('projects.create') }}" class="block px-4 py-2 hover:bg-gray-100"
                            wire:navigate>New Project</a>
                        @can('create', \App\Domain\Billing\Models\Invoice::class)
                            <a href="{{ route('invoices.create') }}" class="block px-4 py-2 hover:bg-gray-100"
                                wire:navigate>New Invoice</a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
