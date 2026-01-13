<div class="space-y-6">
<div class="">
<div class="flex flex-col gap-4 md:flex-row md:items-center">
<select class="rounded-md border-gray-300" wire:model.live="subjectType">
<option value="all">All Types</option>
<option value="{{ \App\Domain\Client\Models\Client::class }}">Clients</option>
<option value="{{ \App\Domain\Project\Models\Project::class }}">Projects</option>
</select>
<select class="rounded-md border-gray-300" wire:model.live="userId">
<option value="all">All Users</option>
 @foreach ($this->users as $user)
 <option value="{{ $user->id }}">{{ $user->name }}</option>
 @endforeach
 </select>
<select class="rounded-md border-gray-300" wire:model.live="perPage">
<option value="15">15</option>
<option value="25">25</option>
<option value="50">50</option>
</select>
</div>
<x-loading />

 @php
 $groups = $this->activities->getCollection()->groupBy(function ($activity) {
 if ($activity->created_at->isToday()) {
 return 'Today';
 }
 if ($activity->created_at->isYesterday()) {
 return 'Yesterday';
 }
 if ($activity->created_at->greaterThan(now()->subDays(7))) {
 return 'This Week';
 }
 return 'Older';
 });
 @endphp

 <div class="space-y-8">
 @forelse ($groups as $label => $items)
 <div>
<h3 class="text-sm font-semibold text-gray-500">{{ $label }}</h3>
<div class="mt-4 space-y-4 border-l border-gray-200 pl-6">
 @foreach ($items as $activity)
 @php
 $subjectUrl = $this->subjectUrl($activity);
 @endphp
 <div class="relative" wire:key="activity-{{ $activity->id }}">
<div class="absolute -left-9 top-1 h-4 w-4 rounded-full bg-blue-600"></div>
<div class="flex items-start gap-4">
<div class="h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center text-sm text-gray-600">
 {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
 </div>
<div>
<p class="text-sm text-gray-700">
 @if ($subjectUrl)
 <a href="{{ $subjectUrl }}" class="font-medium text-blue-600 hover:text-blue-700">{{ $activity->description }}</a>
 @else
 <span class="font-medium">{{ $activity->description }}</span>
 @endif
 </p>
<p class="text-xs text-gray-500 mt-1">{{ $activity->causer?->name ?? 'System' }} - {{ $activity->created_at->diffForHumans() }}</p>
</div>
</div>
</div>
 @endforeach
 </div>
</div>
 @empty
 <x-empty-state title="No activity found" description="Adjust filters or check back later." />
 @endforelse
 </div>
<div class="pt-4">
 {{ $this->activities->links() }}
 </div>
</div>
</div>
