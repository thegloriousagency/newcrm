<div class="space-y-6">
<livewire:tasks.quick-add-task status="{{ \App\Domain\Shared\Enums\TaskStatus::INBOX->value }}" />
<div class="space-y-6">
 @php
 $grouped = $this->tasksByProject;
 $noProject = $grouped->get(null, collect());
 $totalTasks = $grouped->flatten(1)->count();
 @endphp

 @if ($totalTasks === 0)
 <x-empty-state title="No open tasks" description="Your open tasks will show up here." />
 @else
 @foreach ($this->projects as $project)
 @php
 $tasks = $grouped->get($project->id, collect());
 @endphp
 @if ($tasks->isNotEmpty())
 <div class="">
<div class="flex items-center justify-between">
<div>
<h2 class="text-lg font-semibold text-gray-900">{{ $project->name }}</h2>
<p class="text-xs text-gray-500">{{ $tasks->count() }} open tasks</p>
</div>
<a href="{{ route('projects.show', $project->id) }}" class="text-sm text-blue-600 hover:text-blue-700">View project</a>
</div>
<div class="space-y-3">
 @foreach ($tasks as $task)
 <div class="flex items-start justify-between border border-gray-100 rounded-lg p-4" wire:key="project-task-{{ $task->id }}">
<div class="flex items-start gap-3">
<div class="flex flex-col">
<span class="font-medium text-gray-900">{{ $task->title }}</span>
 @if ($task->description)
 <span class="text-xs text-gray-500">{{ $task->description }}</span>
 @endif
 <div class="mt-2 flex flex-wrap gap-2">
 @if ($task->due_date)
 @if ($task->is_overdue)
 <x-badge color="red">Overdue · {{ $task->due_date->toFormattedDateString() }}</x-badge>
 @else
 <x-badge color="gray">{{ $task->due_date->toFormattedDateString() }}</x-badge>
 @endif
 @endif
 @if ($task->priority?->value !== 'none')
 <x-badge :color="$task->priority?->color()">{{ $task->priority?->label() }}</x-badge>
 @endif
 </div>
</div>
</div>
<div class="flex items-center gap-3">
<button class="text-gray-600" wire:click="completeTask({{ $task->id }})">Complete</button>
<button class="text-blue-600" wire:click="openEdit({{ $task->id }})">Edit</button>
<button class="text-red-600" wire:click="confirmDelete({{ $task->id }})">Delete</button>
</div>
</div>
 @endforeach
 </div>
</div>
 @endif
 @endforeach

 <div class="">
<div class="flex items-center justify-between">
<div>
<h2 class="text-lg font-semibold text-gray-900">No Project</h2>
<p class="text-xs text-gray-500">{{ $noProject->count() }} open tasks</p>
</div>
</div>

 @if ($noProject->isEmpty())
 <x-empty-state title="No tasks without a project" description="All open tasks are assigned to projects." />
 @else
 <div class="space-y-3">
 @foreach ($noProject as $task)
 <div class="flex items-start justify-between border border-gray-100 rounded-lg p-4" wire:key="no-project-task-{{ $task->id }}">
<div class="flex flex-col">
<span class="font-medium text-gray-900">{{ $task->title }}</span>
 @if ($task->description)
 <span class="text-xs text-gray-500">{{ $task->description }}</span>
 @endif
 <div class="mt-2 flex flex-wrap gap-2">
 @if ($task->due_date)
 @if ($task->is_overdue)
 <x-badge color="red">Overdue · {{ $task->due_date->toFormattedDateString() }}</x-badge>
 @else
 <x-badge color="gray">{{ $task->due_date->toFormattedDateString() }}</x-badge>
 @endif
 @endif
 @if ($task->priority?->value !== 'none')
 <x-badge :color="$task->priority?->color()">{{ $task->priority?->label() }}</x-badge>
 @endif
 </div>
</div>
<div class="flex items-center gap-3">
<button class="text-gray-600" wire:click="completeTask({{ $task->id }})">Complete</button>
<button class="text-blue-600" wire:click="openEdit({{ $task->id }})">Edit</button>
<button class="text-red-600" wire:click="confirmDelete({{ $task->id }})">Delete</button>
</div>
</div>
 @endforeach
 </div>
 @endif
 </div>
 @endif
 </div>
<x-modal name="confirm-task-delete" :show="$confirmingDeleteId !== null">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete task?</h2>
<p class="mt-2 text-sm text-gray-600">This will soft delete the task and hide it from active lists.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-task-delete')" wire:click="$set('confirmingDeleteId', null)">Cancel</x-button>
<x-button variant="danger" wire:click="delete">Delete</x-button>
</div>
</div>
</x-modal>
<livewire:tasks.task-form />
</div>
