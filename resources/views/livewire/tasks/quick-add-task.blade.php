<div class="bg-white shadow rounded-lg p-4" x-data x-on:focus-quick-add.window="$refs.title.focus()">
<form wire:submit.prevent="save" class="flex flex-col gap-3 md:flex-row md:items-end">
<div class="flex-1">
<label class="text-sm font-medium text-gray-700">Quick add</label>
<input
 type="text"
 class="mt-1 block w-full rounded-md border-gray-300"
 placeholder="Capture a task..."
 wire:model.live="title"
 x-ref="title"
 autofocus
 />
 @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="flex flex-wrap gap-2 items-end">
<div>
<label class="text-sm font-medium text-gray-700">Due</label>
<div class="mt-1 flex items-center gap-2">
<button type="button" class="text-xs text-gray-600 hover:text-gray-900" wire:click="setDueToday">Today</button>
<button type="button" class="text-xs text-gray-600 hover:text-gray-900" wire:click="setDueTomorrow">Tomorrow</button>
<input type="date" class="rounded-md border-gray-300 text-sm" wire:model.live="dueDate" />
</div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Priority</label>
<select class="mt-1 rounded-md border-gray-300 text-sm" wire:model.live="priority">
 @foreach (\App\Domain\Shared\Enums\TaskPriority::cases() as $priorityOption)
 <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
 @endforeach
 </select>
</div>
<x-button type="submit">Add</x-button>
</div>
</form>
</div>
