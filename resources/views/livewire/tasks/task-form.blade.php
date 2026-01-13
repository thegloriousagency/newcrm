<x-modal name="task-form">
<div class="p-6 space-y-4">
<div>
<h2 class="text-lg font-semibold text-gray-900">
 {{ $taskId ? 'Edit Task' : 'Create Task' }}
 </h2>
<p class="text-sm text-gray-500">Capture the details and keep your tasks organized.</p>
</div>
<div class="space-y-4">
<div>
<label class="text-sm font-medium text-gray-700">Title</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="title" />
 @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Description</label>
<textarea rows="3" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="description"></textarea>
 @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Status</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="status">
 @foreach (\App\Domain\Shared\Enums\TaskStatus::cases() as $statusOption)
 <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
 @endforeach
 </select>
 @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Priority</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="priority">
 @foreach (\App\Domain\Shared\Enums\TaskPriority::cases() as $priorityOption)
 <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
 @endforeach
 </select>
 @error('priority') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Project</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="projectId">
<option value="">No project</option>
 @foreach ($this->projects as $project)
 <option value="{{ $project->id }}">{{ $project->name }}</option>
 @endforeach
 </select>
 @error('projectId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
<div>
<label class="text-sm font-medium text-gray-700">Start date</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="startDate" />
 @error('startDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Due date</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="dueDate" />
 @error('dueDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
</div>
<div>
<label class="text-sm font-medium text-gray-700">Tags</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="tagsInput" placeholder="comma-separated" />
</div>
</div>
<div class="flex justify-end gap-3 pt-2">
<x-button variant="secondary" wire:click="cancel">Cancel</x-button>
<x-button wire:click="save">Save</x-button>
</div>
</div>
</x-modal>
