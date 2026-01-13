<div class="" x-data="{ filtersOpen: false }">
<div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
<div class="flex-1">
<div class="relative">
<input type="text" placeholder="Search tasks..." class="block w-full rounded-md border-gray-300 pr-16" wire:model.live.debounce.300ms="search" />
 @if ($search !== '')
 <button wire:click="clearSearch" class="absolute inset-y-0 right-0 flex items-center px-3 text-xs text-gray-500 hover:text-gray-700">
 Clear
 </button>
 @endif
 </div>
</div>
<div class="flex flex-wrap items-center gap-3">
<button type="button" class="text-sm text-gray-600 hover:text-gray-900" @click="filtersOpen = !filtersOpen">
 Filters
 @if ($this->activeFiltersCount() > 0)
 <span class="ml-1 text-xs text-gray-500">({{ $this->activeFiltersCount() }})</span>
 @endif
 </button>
<select class="rounded-md border-gray-300" wire:model.live="sortBy">
<option value="">Default Sort</option>
<option value="due_date">Due Date</option>
<option value="priority">Priority</option>
<option value="created_at">Created</option>
<option value="title">Title</option>
</select>
<select class="rounded-md border-gray-300" wire:model.live="sortDir">
<option value="asc">Asc</option>
<option value="desc">Desc</option>
</select>
<select class="rounded-md border-gray-300" wire:model.live="perPage">
<option value="15">15</option>
<option value="25">25</option>
<option value="50">50</option>
</select>
<x-button variant="secondary" wire:click="resetFilters">Reset</x-button>
</div>
</div>
<div x-show="filtersOpen" x-transition class="rounded-lg border border-gray-100 bg-gray-50 p-4 space-y-3">
<div class="flex flex-wrap gap-3">
 @if ($view === 'all')
 <select class="rounded-md border-gray-300" wire:model.live="status">
<option value="open">Open</option>
<option value="all">All Statuses</option>
 @foreach (\App\Domain\Shared\Enums\TaskStatus::cases() as $statusOption)
 <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
 @endforeach
 </select>
 @endif
 <select class="rounded-md border-gray-300" wire:model.live="filterPriority">
<option value="all">All Priorities</option>
 @foreach (\App\Domain\Shared\Enums\TaskPriority::cases() as $priorityOption)
 <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
 @endforeach
 </select>
<select class="rounded-md border-gray-300" wire:model.live="filterProject">
<option value="">All Projects</option>
 @foreach ($this->projects as $project)
 <option value="{{ $project->id }}">{{ $project->name }}</option>
 @endforeach
 </select>
<div class="flex items-center gap-2 text-sm text-gray-600">
<input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" wire:model.live="overdueOnly" />
<span>Overdue only</span>
</div>
</div>
<div class="flex flex-wrap gap-3">
<div class="flex items-center gap-2 text-sm text-gray-600">
<span>Due from</span>
<input type="date" class="rounded-md border-gray-300" wire:model.live="dueFrom" />
</div>
<div class="flex items-center gap-2 text-sm text-gray-600">
<span>Due to</span>
<input type="date" class="rounded-md border-gray-300" wire:model.live="dueTo" />
</div>
</div>
</div>
<div class="flex flex-wrap items-center justify-between gap-3">
<div class="flex items-center gap-2 text-sm text-gray-600">
<input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" wire:model.live="selectPage" />
<span>Select page</span>
 @if (count($selected))
 <span class="text-xs text-gray-500">{{ count($selected) }} selected</span>
 @endif
 </div>
<div class="flex flex-wrap items-center gap-3">
<select class="rounded-md border-gray-300" wire:model.live="bulkAction">
<option value="">Bulk actions</option>
<option value="complete">Mark complete</option>
<option value="status">Change status</option>
<option value="priority">Change priority</option>
<option value="project">Move to project</option>
<option value="delete">Delete</option>
</select>
 @if ($bulkAction === 'status')
 <select class="rounded-md border-gray-300" wire:model.live="bulkStatus">
<option value="">Select status</option>
 @foreach (\App\Domain\Shared\Enums\TaskStatus::cases() as $statusOption)
 <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
 @endforeach
 </select>
 @endif
 @if ($bulkAction === 'priority')
 <select class="rounded-md border-gray-300" wire:model.live="bulkPriority">
<option value="">Select priority</option>
 @foreach (\App\Domain\Shared\Enums\TaskPriority::cases() as $priorityOption)
 <option value="{{ $priorityOption->value }}">{{ $priorityOption->label() }}</option>
 @endforeach
 </select>
 @endif
 @if ($bulkAction === 'project')
 <select class="rounded-md border-gray-300" wire:model.live="bulkProject">
<option value="">Select project</option>
<option value="none">No project</option>
 @foreach ($this->projects as $project)
 <option value="{{ $project->id }}">{{ $project->name }}</option>
 @endforeach
 </select>
 @endif
 <x-button variant="secondary" wire:click="applyBulkAction">Apply</x-button>
</div>
</div>
<x-loading />
<div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-3 w-10">
<input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" wire:model.live="selectPage" />
</th>
<th class="py-3 cursor-pointer" wire:click="sortBy('title')">
 Task
 @if ($sortBy === 'title')
 <span>{{ $sortDir === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3">Project</th>
<th class="py-3 cursor-pointer" wire:click="sortBy('due_date')">
 Due
 @if ($sortBy === 'due_date')
 <span>{{ $sortDir === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3 cursor-pointer" wire:click="sortBy('priority')">
 Priority
 @if ($sortBy === 'priority')
 <span>{{ $sortDir === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
 @if ($view === 'all')
 <th class="py-3 cursor-pointer" wire:click="sortBy('status')">
 Status
 @if ($sortBy === 'status')
 <span>{{ $sortDir === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
 @endif
 <th class="py-3 text-right">Actions</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($this->tasks as $task)
 <tr class="border-t border-gray-100 {{ $task->is_overdue ? 'bg-red-50/40 border-l-2 border-l-red-500' : '' }}" wire:key="task-row-{{ $task->id }}">
<td class="py-4">
<input
 type="checkbox"
 class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
 wire:model.live="selected"
 value="{{ $task->id }}"
 />
</td>
<td class="py-4">
<div class="flex flex-col">
<span class="font-medium text-gray-900">{{ $task->title }}</span>
 @if ($task->description)
 <span class="text-xs text-gray-500">{{ $task->description }}</span>
 @endif
 </div>
</td>
<td class="py-4">
 @if ($task->project)
 <a href="{{ route('projects.show', $task->project->id) }}">
<x-badge color="gray">{{ $task->project->name }}</x-badge>
</a>
 @else
 <span class="text-xs text-gray-400">No project</span>
 @endif
 </td>
<td class="py-4">
 @if ($this->dueDateLabel($task))
 @if ($task->is_overdue)
 <x-badge color="red">
 Overdue · {{ $task->due_date?->toFormattedDateString() }}
 </x-badge>
 @else
 <x-badge :color="$this->dueDateColor($task)">
 {{ $this->dueDateLabel($task) }}
 </x-badge>
 @endif
 @else
 <span class="text-xs text-gray-400">No due date</span>
 @endif
 </td>
<td class="py-4">
 @if ($task->priority?->value !== 'none')
 <x-badge :color="$task->priority?->color()">
 {{ $task->priority?->label() }}
 </x-badge>
 @else
 <span class="text-xs text-gray-400">None</span>
 @endif
 </td>
 @if ($view === 'all')
 <td class="py-4">
<x-badge :color="$task->status?->color()">
 {{ $task->status?->label() }}
 </x-badge>
</td>
 @endif
 <td class="py-4 text-right">
<div class="relative inline-block text-left" x-data="{ open: false }">
<button @click="open = !open" @click.away="open = false" class="text-gray-500 hover:text-gray-700">
<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
<path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
</svg>
</button>
<div x-show="open" x-transition class="absolute right-0 z-10 mt-2 w-36 origin-top-right rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5">
<div class="py-1">
<button wire:click="openEdit({{ $task->id }})" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Edit</button>
 @if ($task->status?->value !== 'completed')
 <button wire:click="completeTask({{ $task->id }})" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Mark complete</button>
 @else
 <button wire:click="reopenTask({{ $task->id }})" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Reopen</button>
 @endif
 <button wire:click="confirmDelete({{ $task->id }})" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Delete</button>
</div>
</div>
</div>
</td>
</tr>
 @empty
 <tr>
<td colspan="{{ $view === 'all' ? 7 : 6 }}">
<x-empty-state :title="$this->emptyStateTitle()" :description="$this->emptyStateDescription()" />
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-4 md:hidden">
 @forelse ($this->tasks as $task)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="task-card-{{ $task->id }}">
<div class="flex items-start gap-3 {{ $task->is_overdue ? 'border-l-2 border-l-red-500 pl-2' : '' }}">
<input
 type="checkbox"
 class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
 wire:model.live="selected"
 value="{{ $task->id }}"
 />
<div class="flex-1">
<div class="flex items-start justify-between gap-3">
<div>
<div class="text-base font-semibold text-gray-900">{{ $task->title }}</div>
 @if ($task->description)
 <div class="text-xs text-gray-500 mt-1">{{ $task->description }}</div>
 @endif
 </div>
 @if ($view === 'all')
 <x-badge :color="$task->status?->color()">
 {{ $task->status?->label() }}
 </x-badge>
 @endif
 </div>
<div class="mt-3 flex flex-wrap gap-2">
 @if ($task->project)
 <a href="{{ route('projects.show', $task->project->id) }}">
<x-badge color="gray">{{ $task->project->name }}</x-badge>
</a>
 @endif
 @if ($this->dueDateLabel($task))
 @if ($task->is_overdue)
 <x-badge color="red">
 Overdue · {{ $task->due_date?->toFormattedDateString() }}
 </x-badge>
 @else
 <x-badge :color="$this->dueDateColor($task)">
 {{ $this->dueDateLabel($task) }}
 </x-badge>
 @endif
 @endif
 @if ($task->priority?->value !== 'none')
 <x-badge :color="$task->priority?->color()">
 {{ $task->priority?->label() }}
 </x-badge>
 @endif
 </div>
<div class="mt-4 flex gap-3">
<button class="text-blue-600" wire:click="openEdit({{ $task->id }})">Edit</button>
 @if ($task->status?->value !== 'completed')
 <button class="text-gray-600" wire:click="completeTask({{ $task->id }})">Mark complete</button>
 @else
 <button class="text-gray-600" wire:click="reopenTask({{ $task->id }})">Reopen</button>
 @endif
 <button class="text-red-600" wire:click="confirmDelete({{ $task->id }})">Delete</button>
</div>
</div>
</div>
</div>
 @empty
 <x-empty-state :title="$this->emptyStateTitle()" :description="$this->emptyStateDescription()" />
 @endforelse
 </div>
<div class="pt-4">
 {{ $this->tasks->links() }}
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
<x-modal name="confirm-task-bulk-delete">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete selected tasks?</h2>
<p class="mt-2 text-sm text-gray-600">This will soft delete all selected tasks.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-task-bulk-delete')">Cancel</x-button>
<x-button variant="danger" wire:click="confirmBulkDelete">Delete</x-button>
</div>
</div>
</x-modal>
</div>
