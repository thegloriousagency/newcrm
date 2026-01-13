<div class="space-y-6">
<div class="">
<div class="flex flex-col gap-4 lg:flex-row lg:items-center">
<div class="flex-1">
<input type="text" placeholder="Search projects..." class="block w-full rounded-md border-gray-300" wire:model.live.debounce.300ms="search" />
</div>
<div class="flex flex-wrap gap-3">
<select class="rounded-md border-gray-300" wire:model.live="statusFilter">
<option value="all">All Statuses</option>
 @foreach (\App\Domain\Shared\Enums\ProjectStatus::cases() as $status)
 <option value="{{ $status->value }}">{{ $status->label() }}</option>
 @endforeach
 </select>
<select class="rounded-md border-gray-300" wire:model.live="priorityFilter">
<option value="all">All Priorities</option>
<option value="low">Low</option>
<option value="medium">Medium</option>
<option value="high">High</option>
<option value="urgent">Urgent</option>
</select>
<select class="rounded-md border-gray-300" wire:model.live="clientFilter">
<option value="all">All Clients</option>
 @foreach ($this->clients as $client)
 <option value="{{ $client->id }}">{{ $client->name }}</option>
 @endforeach
 </select>
<select class="rounded-md border-gray-300" wire:model.live="perPage">
<option value="15">15</option>
<option value="25">25</option>
<option value="50">50</option>
</select>
<x-button variant="secondary" wire:click="resetFilters">Reset</x-button>
</div>
</div>
<x-loading />
<div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-3 cursor-pointer" wire:click="sortBy('name')">
 Name
 @if ($sortField === 'name')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3 cursor-pointer" wire:click="sortBy('status')">
 Status
 @if ($sortField === 'status')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3">Priority</th>
<th class="py-3 cursor-pointer" wire:click="sortBy('budget')">
 Budget
 @if ($sortField === 'budget')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3">Est. Hours</th>
<th class="py-3">Hourly Rate</th>
<th class="py-3">Outstanding</th>
<th class="py-3 cursor-pointer" wire:click="sortBy('deadline')">
 Deadline
 @if ($sortField === 'deadline')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3 text-right">Actions</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($this->projects as $project)
 <tr class="border-t border-gray-100" wire:key="project-row-{{ $project->id }}">
<td class="py-4">
<div class="flex items-center gap-3">
<x-avatar :src="$project->logo_thumb_url" :name="$project->name" size="sm" fallback="project" />
<a href="{{ route('projects.show', $project->id) }}" class="font-medium text-gray-900 hover:text-blue-600">{{ $project->name }}</a>
</div>
</td>
<td class="py-4">
<x-badge :color="$this->statusBadgeColor($project->status?->value)">
 {{ $project->status?->label() ?? 'Unknown' }}
 </x-badge>
</td>
<td class="py-4">
<x-badge :color="$this->priorityBadgeColor($project->priority?->value)">
 {{ $project->priority?->label() ?? 'Unknown' }}
 </x-badge>
</td>
<td class="py-4">
<x-money :amount="$project->budget ?? 0" :currency="$project->currency" />
</td>
<td class="py-4">{{ $project->estimated_hours !== null ? number_format($project->estimated_hours, 2) : '-' }}</td>
<td class="py-4">
<x-money :amount="$project->hourly_rate" :currency="$project->currency" />
</td>
<td class="py-4">
<span class="{{ $project->outstanding_balance > 0 ? 'text-red-600' : 'text-green-600' }}">
<x-money :amount="$project->outstanding_balance" :currency="$project->currency" />
</span>
</td>
<td class="py-4">
<div class="flex items-center gap-2">
<span>{{ $project->deadline?->toDateString() ?? '-' }}</span>
 @if ($project->deadline && $project->deadline->isPast() && ! in_array($project->status?->value, ['completed', 'cancelled'], true))
 <span class="text-xs text-red-600">Overdue</span>
 @endif
 </div>
</td>
<td class="py-4 text-right">
<div class="relative inline-block text-left" x-data="{ open: false }">
<button @click="open = !open" @click.away="open = false" class="text-gray-500 hover:text-gray-700">
<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
<path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
</svg>
</button>
<div x-show="open" x-transition class="absolute right-0 z-10 mt-2 w-36 origin-top-right rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5">
<div class="py-1">
<a href="{{ route('projects.show', $project->id) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">View</a>
<a href="{{ route('projects.edit', $project->id) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Edit</a>
<button wire:click="confirmDelete({{ $project->id }})" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Delete</button>
</div>
</div>
</div>
</td>
</tr>
 @empty
 <tr>
<td colspan="9">
<x-empty-state title="No projects found" description="Try adjusting your search or filters.">
<a href="{{ route('projects.create') }}">
<x-button>Create your first project</x-button>
</a>
</x-empty-state>
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-4 md:hidden">
 @forelse ($this->projects as $project)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="project-card-{{ $project->id }}">
<div class="flex items-start gap-3">
<x-avatar :src="$project->logo_thumb_url" :name="$project->name" size="md" fallback="project" />
<div class="flex-1">
<div class="flex items-start justify-between">
<div>
<a href="{{ route('projects.show', $project->id) }}" class="text-base font-semibold text-gray-900">
 {{ $project->name }}
 </a>
<p class="text-sm text-gray-500">Budget: <x-money :amount="$project->budget ?? 0" :currency="$project->currency" /></p>
<p class="text-sm text-gray-500">Est. Hours: {{ $project->estimated_hours !== null ? number_format($project->estimated_hours, 2) : '-' }}</p>
<p class="text-sm text-gray-500">Hourly Rate: <x-money :amount="$project->hourly_rate" :currency="$project->currency" /></p>
</div>
<x-badge :color="$this->statusBadgeColor($project->status?->value)">
 {{ $project->status?->label() ?? 'Unknown' }}
 </x-badge>
</div>
<div class="mt-3 text-sm text-gray-600">Priority: {{ $project->priority?->label() ?? 'Unknown' }}</div>
<div class="mt-1 text-sm text-gray-600">Outstanding: <span class="{{ $project->outstanding_balance > 0 ? 'text-red-600' : 'text-green-600' }}"><x-money :amount="$project->outstanding_balance" :currency="$project->currency" /></span></div>
<div class="mt-1 text-sm text-gray-600">Deadline: {{ $project->deadline?->toDateString() ?? '-' }}</div>
<div class="mt-4 flex gap-3">
<a href="{{ route('projects.show', $project->id) }}" class="text-blue-600">View</a>
<a href="{{ route('projects.edit', $project->id) }}" class="text-gray-600">Edit</a>
<button class="text-red-600" wire:click="confirmDelete({{ $project->id }})">Delete</button>
</div>
</div>
</div>
</div>
 @empty
 <x-empty-state title="No projects found" description="Try adjusting your search or filters.">
<a href="{{ route('projects.create') }}">
<x-button>Create your first project</x-button>
</a>
</x-empty-state>
 @endforelse
 </div>
<div class="pt-4">
 {{ $this->projects->links() }}
 </div>
</div>
<x-modal name="confirm-project-delete" :show="$confirmingDeleteId !== null">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete project?</h2>
<p class="mt-2 text-sm text-gray-600">This will soft delete the project.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-project-delete')" wire:click="$set('confirmingDeleteId', null)">Cancel</x-button>
<x-button variant="danger" wire:click="delete">Delete</x-button>
</div>
</div>
</x-modal>
</div>
