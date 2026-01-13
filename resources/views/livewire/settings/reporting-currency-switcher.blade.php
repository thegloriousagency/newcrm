<div class="flex items-center gap-2">
    <select class="rounded-md border-gray-200 bg-white pl-2 pr-3 py-1 text-sm text-gray-700" wire:model.live="reportingCurrency">
        @foreach ($options as $option)
            <option value="{{ $option->value }}">{{ $option->label() }}</option>
        @endforeach
    </select>
</div>
