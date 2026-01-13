<div class="space-y-6">
<div class="py-3">
<div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
<div class="flex items-center gap-4">
<x-avatar :src="$project->logo_thumb_url" :name="$project->name" size="md" fallback="project" />
<div>
<div class="flex flex-wrap items-center gap-3">
<h2 class="text-2xl font-semibold text-gray-900">{{ $project->name }}</h2>
@php
    $priority = $project->priority?->value;
@endphp
@if ($priority)
<span class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700">
@if ($priority === 'urgent')
<svg class="h-3.5 w-3.5 text-red-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
<path d="M10 1.5 18.5 10 10 18.5 1.5 10 10 1.5Z" />
<path d="M10 5.5a1 1 0 0 1 1 1v5a1 1 0 1 1-2 0v-5a1 1 0 0 1 1-1Zm0 9.5a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5Z" />
</svg>
@elseif ($priority === 'high')
<svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
<path d="M10 2 19 18H1L10 2Z" />
</svg>
@elseif ($priority === 'medium')
<svg class="h-3.5 w-3.5 text-green-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
<circle cx="10" cy="10" r="8" />
</svg>
@elseif ($priority === 'low')
<svg class="h-3.5 w-3.5 text-blue-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
<path d="M1 2h18L10 18 1 2Z" />
</svg>
@endif
<span>{{ $project->priority?->label() }}</span>
</span>
@endif
</div>
<p class="text-sm text-gray-500">{{ $project->client?->name ?? 'No client' }}</p>
</div>
</div>
<div class="flex flex-wrap items-center gap-3">
 @php
 $currentStatus = $project->status;
 $currentStyles = $currentStatus?->chipStyles() ?? [
 'bg' => 'bg-gray-100',
 'text' => 'text-gray-700',
 'dot' => 'bg-gray-400',
 ];
 @endphp
 <div x-data="{ open: false }" class="relative">
<button
 type="button"
 @click="open = !open"
 @keydown.escape.window="open = false"
 class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm font-medium shadow-sm {{ $currentStyles['bg'] }} {{ $currentStyles['text'] }}"
 aria-haspopup="true"
 :aria-expanded="open"
 >
<span class="h-2.5 w-2.5 rounded-full {{ $currentStyles['dot'] }}"></span>
<span>{{ $currentStatus?->label() ?? 'Unknown' }}</span>
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 opacity-60" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" d="m19.5 9-7.5 7.5L4.5 9" />
</svg>
</button>
<div
 x-show="open"
 x-transition
 @click.outside="open = false"
 class="flex flex-col gap-2 absolute right-0 mt-2 w-64 rounded-xl bg-white p-2 shadow-lg ring-1 ring-black/5 z-20"
 >
 @foreach ($statusOptions as $status)
 @php $styles = $status->chipStyles(); @endphp
 <button
 type="button"
 wire:click="updateStatus('{{ $status->value }}')"
 @click="open = false"
 class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium {{ $styles['bg'] }} {{ $styles['text'] }}"
 >
<span class="h-2.5 w-2.5 rounded-full {{ $styles['dot'] }}"></span>
<span>{{ $status->label() }}</span>
</button>
 @endforeach
 </div>
</div>
<a href="{{ route('projects.edit', $project->id) }}">
<x-button variant="secondary">Edit Project</x-button>
</a>
</div>
</div>
</div>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
<div class="lg:col-span-2 space-y-6">
<div class="border-b border-gray-200">
<nav class="flex gap-4">
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'overview' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'overview')">Overview</button>
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'details' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'details')">Details</button>
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'team' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'team')">Team ({{ $project->team->count() }})</button>
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'payments' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'payments')">Payments</button>
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'tasks' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'tasks')">Tasks ({{ $this->openTasksCount }})</button>
<button class="pb-3 text-sm font-medium {{ $selectedTab === 'activities' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('selectedTab', 'activities')">Activity</button>
</nav>
</div>
<div class="pt-4">

 @if ($selectedTab === 'overview')
 <div class="space-y-4">
<div class="flex items-center justify-between">
<h3 class="text-lg font-semibold text-gray-900">Project Overview</h3>
</div>
<p class="text-sm text-gray-700">{{ $project->description ?? 'No description provided.' }}</p>
<div class="grid grid-cols-2 gap-4 text-sm">
<div>
<p class="text-gray-500">Project Manager</p>
<p class="font-medium text-gray-900">{{ $project->projectManager?->name ?? 'Unassigned' }}</p>
</div>
<div>
<p class="text-gray-500">Start Date</p>
<p class="font-medium text-gray-900">{{ $project->start_date?->toDateString() ?? '-' }}</p>
</div>
<div>
<p class="text-gray-500">Deadline</p>
<p class="font-medium text-gray-900">{{ $project->deadline?->toDateString() ?? '-' }}</p>
</div>
<div>
<p class="text-gray-500">End Date</p>
<p class="font-medium text-gray-900">{{ $project->end_date?->toDateString() ?? '-' }}</p>
</div>
<div>
<p class="text-gray-500">Estimated Hours</p>
<p class="font-medium text-gray-900">{{ $project->estimated_hours !== null ? number_format($project->estimated_hours, 2) : '-' }}</p>
</div>
<div>
<p class="text-gray-500">Hourly Rate</p>
<p class="font-medium text-gray-900"><x-money :amount="$project->hourly_rate" :currency="$project->currency" /></p>
</div>
</div>
<div>
<p class="text-gray-500 text-sm">Budget Progress</p>
<div class="mt-2 h-2 w-full rounded-full bg-gray-200">
<div class="h-2 rounded-full bg-blue-600" style="width: {{ $this->budgetProgress() }}%"></div>
</div>
<div class="mt-2 flex justify-between text-xs text-gray-500">
<span><x-money :amount="$project->actual_cost ?? 0" :currency="$project->currency" /> spent</span>
<span><x-money :amount="$project->budget ?? 0" :currency="$project->currency" /> budget</span>
</div>
</div>
</div>
 @elseif ($selectedTab === 'details')
 <div class="space-y-3 text-sm text-gray-700">
<div class="flex justify-between"><span>Client</span><span class="font-medium">{{ $project->client?->name }}</span></div>
<div class="flex justify-between"><span>Status</span><span class="font-medium">{{ $project->status?->label() ?? 'Unknown' }}</span></div>
<div class="flex justify-between"><span>Priority</span><span class="font-medium">{{ $project->priority?->label() ?? 'Unknown' }}</span></div>
<div class="flex justify-between"><span>End Date</span><span class="font-medium">{{ $project->end_date?->toDateString() ?? '-' }}</span></div>
<div class="flex justify-between"><span>Notes</span><span class="font-medium">{{ $project->notes ?? '-' }}</span></div>
</div>
 @elseif ($selectedTab === 'team')
 <div class="space-y-4">
<form wire:submit.prevent="addTeamMember" class="flex flex-col gap-3 md:flex-row md:items-end">
<div class="flex-1">
<label class="text-sm font-medium text-gray-700">Team Member</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="newTeamMemberId">
<option value="">Select user</option>
 @foreach ($this->users as $user)
 <option value="{{ $user->id }}">{{ $user->name }}</option>
 @endforeach
 </select>
 @error('newTeamMemberId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-sm font-medium text-gray-700">Role</label>
<select class="mt-1 block rounded-md border-gray-300" wire:model="newTeamMemberRole">
<option value="member">Member</option>
<option value="lead">Lead</option>
<option value="observer">Observer</option>
</select>
 @error('newTeamMemberRole') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<x-button type="submit">Add</x-button>
</form>
<div class="space-y-3">
 @forelse ($project->team as $member)
 <div class="flex items-center justify-between border border-gray-100 rounded-lg p-3" wire:key="project-team-{{ $member->id }}">
<div>
<p class="text-sm font-medium text-gray-900">{{ $member->name }}</p>
<p class="text-xs text-gray-500">{{ $member->pivot->role }}</p>
</div>
<button class="text-sm text-red-600 hover:text-red-700" wire:click="removeTeamMember({{ $member->id }})">Remove</button>
</div>
 @empty
 <x-empty-state title="No team members" description="Assign team members to collaborate." />
 @endforelse
 </div>
</div>
 @elseif ($selectedTab === 'payments')
 <livewire:projects.payments-list :project-id="$project->id" />
 @elseif ($selectedTab === 'tasks')
 <div class="space-y-4">
<livewire:tasks.quick-add-task :project-id="$project->id" status="{{ \App\Domain\Shared\Enums\TaskStatus::INBOX->value }}" />
<livewire:tasks.tasks-list view="all" :filter-project="$project->id" />
<livewire:tasks.task-form />
</div>
 @else
 <div class="space-y-4">
 @forelse ($project->activities as $activity)
 <div class="flex items-start gap-4 border-b border-gray-100 pb-4" wire:key="project-activity-{{ $activity->id }}">
<div class="h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center text-sm text-gray-600">
 {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
 </div>
<div>
<p class="text-sm text-gray-700">{{ $activity->description }}</p>
<p class="text-xs text-gray-500 mt-1">{{ $activity->causer?->name ?? 'System' }} - {{ $activity->created_at->diffForHumans() }}</p>
</div>
</div>
 @empty
 <x-empty-state title="No activity" description="Project activity will appear here." />
 @endforelse
 </div>
 @endif
 </div>
</div>
<div class="space-y-4">
<div class="flex items-center justify-between">
<h3 class="text-lg font-semibold text-gray-900">Notes</h3>
<span class="text-xs text-gray-500">{{ $project->notes_count ?? 0 }}</span>
</div>
<livewire:projects.project-notes :project-id="$project->id" />
</div>
</div>
</div>
