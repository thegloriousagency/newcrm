<div
 x-data
 x-on:keydown.window="
 if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') {
 $event.preventDefault();
 $wire.open();
 }
"
 class="flex items-center justify-end"
>
<button
 type="button"
 wire:click="open"
 class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition hover:bg-gray-50"
 >
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m1.85-4.15a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
</svg>
<span>Search</span>
</button>
<x-modal name="global-search" maxWidth="2xl" focusable>
<div class="border-b border-gray-100 px-4 py-3">
<div class="flex items-center gap-3">
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m1.85-4.15a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
</svg>
<input
 type="text"
 wire:model.live.debounce.300ms="query"
 wire:keydown.arrow-down.prevent="moveDown"
 wire:keydown.arrow-up.prevent="moveUp"
 wire:keydown.enter.prevent="selectHighlighted"
 placeholder="Search clients, projects, tasks..."
 class="w-full border-0 bg-transparent text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-0"
 />
</div>
</div>
<div class="max-h-[28rem] overflow-y-auto">
 @if ($query === '')
 <div class="px-6 py-10 text-center text-sm text-gray-500">
 Start typing to search across clients, projects, and tasks.
 </div>
 @elseif ($this->totalResults === 0)
 <div class="px-6 py-10 text-center text-sm text-gray-500">
 No results found for"{{ $query }}".
 </div>
 @else
 @php $index = 0; @endphp

 @if (count($this->results['clients']) > 0)
 <div class="px-4 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-500">Clients</div>
<div class="px-2 pb-2 pt-2 space-y-1">
 @foreach ($this->results['clients'] as $result)
 @php $active = $highlightedIndex === $index; @endphp
 <button
 type="button"
 wire:click="selectResult({{ $index }})"
 class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition {{ $active ? 'bg-blue-50 text-blue-900' : 'text-gray-700 hover:bg-gray-50' }}"
 >
<div>
<div class="font-medium">{{ $result['title'] }}</div>
 @if ($result['subtitle'])
 <div class="text-xs text-gray-500">{{ $result['subtitle'] }}</div>
 @endif
 </div>
 @if ($result['badge'])
 <x-badge :color="$result['badge']['color']">{{ $result['badge']['label'] }}</x-badge>
 @endif
 </button>
 @php $index++; @endphp
 @endforeach
 </div>
 @endif

 @if (count($this->results['projects']) > 0)
 <div class="px-4 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Projects</div>
<div class="px-2 pb-2 pt-2 space-y-1">
 @foreach ($this->results['projects'] as $result)
 @php $active = $highlightedIndex === $index; @endphp
 <button
 type="button"
 wire:click="selectResult({{ $index }})"
 class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition {{ $active ? 'bg-blue-50 text-blue-900' : 'text-gray-700 hover:bg-gray-50' }}"
 >
<div>
<div class="font-medium">{{ $result['title'] }}</div>
 @if ($result['subtitle'])
 <div class="text-xs text-gray-500">{{ $result['subtitle'] }}</div>
 @endif
 </div>
 @if ($result['badge'])
 <x-badge :color="$result['badge']['color']">{{ $result['badge']['label'] }}</x-badge>
 @endif
 </button>
 @php $index++; @endphp
 @endforeach
 </div>
 @endif

 @if (count($this->results['tasks']) > 0)
 <div class="px-4 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Tasks</div>
<div class="px-2 pb-4 pt-2 space-y-1">
 @foreach ($this->results['tasks'] as $result)
 @php $active = $highlightedIndex === $index; @endphp
 <button
 type="button"
 wire:click="selectResult({{ $index }})"
 class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition {{ $active ? 'bg-blue-50 text-blue-900' : 'text-gray-700 hover:bg-gray-50' }}"
 >
<div>
<div class="font-medium">{{ $result['title'] }}</div>
 @if ($result['subtitle'])
 <div class="text-xs text-gray-500">{{ $result['subtitle'] }}</div>
 @endif
 </div>
 @if ($result['badge'])
 <x-badge :color="$result['badge']['color']">{{ $result['badge']['label'] }}</x-badge>
 @endif
 </button>
 @php $index++; @endphp
 @endforeach
 </div>
 @endif
 @endif
 </div>
</x-modal>
</div>
