<div class="space-y-6">
@php
$activeProject = $client->projects->contains(function ($project) {
    return ! in_array($project->status?->value, [\App\Domain\Shared\Enums\ProjectStatus::COMPLETED->value, \App\Domain\Shared\Enums\ProjectStatus::CANCELLED->value], true);
});
$statusLabel = $activeProject ? 'Active' : 'Not Active';
$statusStyles = $activeProject
    ? ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'dot' => 'bg-green-500']
    : ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'dot' => 'bg-gray-400'];
@endphp
<div class="bg-white shadow rounded-lg p-6">
<div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
<div class="flex items-center gap-4">
<x-avatar :src="$client->logo_thumb_url" :name="$client->name" size="md" fallback="client" />
<div>
<h2 class="text-2xl font-semibold text-gray-900">{{ $client->name }}</h2>
<p class="text-sm text-gray-500">{{ $client->email ?? 'No email' }}</p>
</div>
</div>
<div class="flex items-center gap-3">
<div class="inline-flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium {{ $statusStyles['bg'] }} {{ $statusStyles['text'] }}">
<span class="h-2.5 w-2.5 rounded-full {{ $statusStyles['dot'] }}"></span>
<span>{{ $statusLabel }}</span>
</div>
<div x-data="{ open: false }" class="relative">
<button
 type="button"
 @click="open = !open"
 @keydown.escape.window="open = false"
 class="inline-flex items-center justify-center rounded-md border border-gray-200 p-2 text-gray-600 shadow-sm hover:bg-gray-50"
 aria-label="Client actions"
 :aria-expanded="open"
 >
<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
<path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
</svg>
</button>
<div
 x-show="open"
 x-transition
 @click.outside="open = false"
 class="absolute right-0 mt-2 w-40 rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5 z-20"
 >
<div class="py-1 text-sm text-gray-700">
<a href="{{ route('clients.edit', $client->id) }}" class="block px-4 py-2 hover:bg-gray-100">Edit</a>
<button wire:click="confirmDelete" class="block w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100">Delete</button>
</div>
</div>
</div>
</div>
</div>
</div>
<div class="border-b border-gray-200">
<nav class="flex gap-4">
<button class="pb-3 text-sm font-medium {{ $tab === 'details' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'details')">Details</button>
<button class="pb-3 text-sm font-medium {{ $tab === 'projects' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'projects')">Projects ({{ $client->projects->count() }})</button>
<button class="pb-3 text-sm font-medium {{ $tab === 'taxes' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'taxes')">Tax Rates ({{ $client->clientTaxes->count() }})</button>
<button class="pb-3 text-sm font-medium {{ $tab === 'activities' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'activities')">Activity</button>
</nav>
</div>

 @if ($tab === 'details')
 <div class="bg-white shadow rounded-lg p-6">
<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
<div>
<h3 class="text-sm font-medium text-gray-500">Contact</h3>
<p class="mt-2 text-sm text-gray-900">Email: {{ $client->email ?? '-' }}</p>
<p class="mt-1 text-sm text-gray-900">Phone: {{ $client->phone ?? '-' }}</p>
<p class="mt-1 text-sm text-gray-900">Website: {{ $client->website ?? '-' }}</p>
</div>
<div>
<h3 class="text-sm font-medium text-gray-500">Address</h3>
<p class="mt-2 text-sm text-gray-900">{{ $client->address ?? '-' }}</p>
<p class="mt-1 text-sm text-gray-900">{{ $client->city ?? '-' }}, {{ $client->state ?? '-' }} {{ $client->postal_code ?? '' }}</p>
<p class="mt-1 text-sm text-gray-900">{{ $client->country ?? '-' }}</p>
</div>
</div>
<div class="mt-6">
<h3 class="text-sm font-medium text-gray-500">Notes</h3>
<p class="mt-2 text-sm text-gray-900">{{ $client->notes ?? 'No notes added.' }}</p>
</div>
</div>
 @elseif ($tab === 'projects')
 <div class="flex justify-between items-center">
<h3 class="text-lg font-semibold text-gray-900">Projects</h3>
<a href="{{ route('projects.create', ['client' => $client->id]) }}">
<x-button>+ Add Project</x-button>
</a>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-2">Name</th>
<th class="py-2">Code</th>
<th class="py-2">Status</th>
<th class="py-2">Priority</th>
<th class="py-2">Deadline</th>
</tr>
</thead>
<tbody>
 @forelse ($client->projects as $project)
<tr class="border-t border-gray-100" wire:key="client-project-row-{{ $project->id }}">
<td class="py-3">
<a href="{{ route('projects.show', $project->id) }}" class="text-blue-600 hover:text-blue-700">
 {{ $project->name }}
 </a>
</td>
<td class="py-3">{{ $project->code ?? '-' }}</td>
<td class="py-3">
<x-badge :color="$project->status?->color() ?? 'gray'">
 {{ $project->status?->label() ?? 'Unknown' }}
 </x-badge>
</td>
<td class="py-3">
<x-badge :color="$project->priority?->color() ?? 'gray'">
 {{ $project->priority?->label() ?? 'Unknown' }}
 </x-badge>
</td>
<td class="py-3">{{ $project->deadline?->toDateString() ?? '-' }}</td>
</tr>
 @empty
 <tr>
<td colspan="5">
<x-empty-state title="No projects yet" description="Create a project to start tracking work." />
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-4 md:hidden">
 @forelse ($client->projects as $project)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="client-project-card-{{ $project->id }}">
<div class="flex items-start justify-between">
<a href="{{ route('projects.show', $project->id) }}" class="text-base font-semibold text-gray-900">
 {{ $project->name }}
 </a>
<x-badge :color="$project->status?->color() ?? 'gray'">
 {{ $project->status?->label() ?? 'Unknown' }}
 </x-badge>
</div>
<p class="mt-2 text-sm text-gray-500">{{ $project->code ?? 'No code' }}</p>
<p class="mt-2 text-sm text-gray-500">Deadline: {{ $project->deadline?->toDateString() ?? '-' }}</p>
</div>
 @empty
 <x-empty-state title="No projects yet" description="Create a project to start tracking work." />
 @endforelse
 </div>
</div>
 @elseif ($tab === 'taxes')
     @livewire('clients.client-tax-manager', ['client' => $client], key($client->id))
 @else
     <div class="bg-white shadow rounded-lg p-6">
         <div class="space-y-4">
             @forelse ($client->activities as $activity)
                 <div class="flex items-start gap-4 border-b border-gray-100 pb-4" wire:key="client-activity-{{ $activity->id }}">
                     <div class="h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center text-sm text-gray-600">
                         {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
                     </div>
                     <div>
                         <p class="text-sm text-gray-700">{{ $activity->description }}</p>
                         <p class="text-xs text-gray-500 mt-1">{{ $activity->causer?->name ?? 'System' }} - {{ $activity->created_at->diffForHumans() }}</p>
                     </div>
                 </div>
             @empty
                 <x-empty-state title="No activity" description="Client activity will appear here." />
             @endforelse
         </div>
     </div>
 @endif

 <x-modal name="confirm-client-detail-delete" :show="$confirmingDelete">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete client?</h2>
<p class="mt-2 text-sm text-gray-600">This will soft delete the client and hide it from active lists.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-client-detail-delete')" wire:click="$set('confirmingDelete', false)">Cancel</x-button>
<x-button variant="danger" wire:click="delete">Delete</x-button>
</div>
</div>
</x-modal>
</div>
