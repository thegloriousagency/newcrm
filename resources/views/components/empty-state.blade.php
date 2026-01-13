@props([
    'title' => 'No results',
    'description' => null,
])

<div class="text-center py-10">
    <div class="mx-auto h-12 w-12 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0H4" />
        </svg>
    </div>
    <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
