<div class="space-y-6">
<div class="">
<div class="flex flex-col gap-4 lg:flex-row lg:items-center">
<div class="flex-1">
<input type="text" placeholder="Search clients..." class="block w-full rounded-md border-gray-300" wire:model.live.debounce.300ms="search" />
</div>
<div class="flex flex-wrap gap-3">
<select class="rounded-md border-gray-300" wire:model.live="statusFilter">
<option value="all">All Statuses</option>
<option value="active">Active</option>
<option value="inactive">Inactive</option>
<option value="archived">Archived</option>
</select>
<select class="rounded-md border-gray-300" wire:model.live="typeFilter">
<option value="all">All Types</option>
<option value="individual">Individual</option>
<option value="company">Company</option>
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
<th class="py-3">Projects</th>
<th class="py-3 text-right">Actions</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($this->clients as $client)
 <tr class="border-t border-gray-100" wire:key="client-row-{{ $client->id }}">
<td class="py-4">
<div class="flex items-center gap-3">
<x-avatar :src="$client->logo_thumb_url" :name="$client->name" size="sm" fallback="client" />
<a href="{{ route('clients.show', $client->id) }}" class="font-medium text-gray-900 hover:text-blue-600">{{ $client->name }}</a>
</div>
</td>
<td class="py-4">
<x-badge :color="$this->statusBadgeColor($client->status?->value)">
 {{ $client->status?->label() ?? 'Unknown' }}
 </x-badge>
</td>
<td class="py-4">
<div class="flex items-center gap-1">
 @forelse ($client->projects->take(5) as $project)
 <a href="{{ route('projects.show', $project->id) }}" title="{{ $project->name }}" wire:key="client-{{ $client->id }}-project-{{ $project->id }}">
<x-avatar :src="$project->logo_thumb_url" :name="$project->name" size="sm" fallback="project" class="hover:ring-2 hover:ring-blue-500" />
</a>
 @empty
 <span class="text-gray-400 text-xs">No projects</span>
 @endforelse
 @if ($client->projects->count() > 5)
 <span class="text-xs text-gray-500 ml-1">+{{ $client->projects->count() - 5 }}</span>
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
<a href="{{ route('clients.show', $client->id) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">View</a>
<a href="{{ route('clients.edit', $client->id) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Edit</a>
<button wire:click="confirmDelete({{ $client->id }})" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Delete</button>
</div>
</div>
</div>
</td>
</tr>
 @empty
 <tr>
<td colspan="4">
<x-empty-state title="No clients found" description="Try adjusting your search or filters.">
<a href="{{ route('clients.create') }}">
<x-button>Create your first client</x-button>
</a>
</x-empty-state>
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-4 md:hidden">
 @forelse ($this->clients as $client)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="client-card-{{ $client->id }}">
<div class="flex items-start gap-3">
<x-avatar :src="$client->logo_thumb_url" :name="$client->name" size="md" fallback="client" />
<div class="flex-1">
<div class="flex items-start justify-between">
<div>
<a href="{{ route('clients.show', $client->id) }}" class="text-base font-semibold text-gray-900">
 {{ $client->name }}
 </a>
</div>
<x-badge :color="$this->statusBadgeColor($client->status?->value)">
 {{ $client->status?->label() ?? 'Unknown' }}
 </x-badge>
</div>
<div class="mt-3 text-xs text-gray-500">Projects:</div>
<div class="mt-1 flex items-center gap-1">
 @forelse ($client->projects->take(5) as $project)
 <a href="{{ route('projects.show', $project->id) }}" title="{{ $project->name }}" wire:key="client-mobile-{{ $client->id }}-project-{{ $project->id }}">
<x-avatar :src="$project->logo_thumb_url" :name="$project->name" size="sm" fallback="project" class="hover:ring-2 hover:ring-blue-500" />
</a>
 @empty
 <span class="text-gray-400 text-xs">No projects</span>
 @endforelse
 @if ($client->projects->count() > 5)
 <span class="text-xs text-gray-500 ml-1">+{{ $client->projects->count() - 5 }}</span>
 @endif
 </div>
<div class="mt-4 flex gap-3">
<a href="{{ route('clients.show', $client->id) }}" class="text-blue-600">View</a>
<a href="{{ route('clients.edit', $client->id) }}" class="text-gray-600">Edit</a>
<button class="text-red-600" wire:click="confirmDelete({{ $client->id }})">Delete</button>
</div>
</div>
</div>
</div>
 @empty
 <x-empty-state title="No clients found" description="Try adjusting your search or filters.">
<a href="{{ route('clients.create') }}">
<x-button>Create your first client</x-button>
</a>
</x-empty-state>
 @endforelse
 </div>
<div class="pt-4">
 {{ $this->clients->links() }}
 </div>
</div>
<x-modal name="confirm-client-delete" :show="$confirmingDeleteId !== null">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete client?</h2>
<p class="mt-2 text-sm text-gray-600">This will soft delete the client and hide it from active lists.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-client-delete')" wire:click="$set('confirmingDeleteId', null)">Cancel</x-button>
<x-button variant="danger" wire:click="delete">Delete</x-button>
</div>
</div>
</x-modal>
</div>
