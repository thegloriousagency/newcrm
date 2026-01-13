<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
<a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-700">View all</a>
</div>
<div class="mt-6 space-y-4">
 @forelse ($this->activities as $activity)
 @php
 $subjectUrl = $this->subjectUrl($activity);
 @endphp
 <div class="flex items-start gap-4" wire:key="dashboard-activity-{{ $activity->id }}">
<div class="mt-1 h-8 w-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-600 text-sm font-medium">
 {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
 </div>
<div class="flex-1">
<div class="text-sm text-gray-700">
 @if ($subjectUrl)
 <a href="{{ $subjectUrl }}" class="font-medium text-blue-600 hover:text-blue-700">
 {{ $activity->description }}
 </a>
 @else
 <span class="font-medium">{{ $activity->description }}</span>
 @endif
 </div>
<div class="text-xs text-gray-500 mt-1">
 {{ $activity->causer?->name ?? 'System' }} - {{ $activity->created_at->diffForHumans() }}
 </div>
</div>
</div>
 @empty
 <x-empty-state title="No recent activity" description="Once you start working with clients and projects, updates will appear here." />
 @endforelse
 </div>
</div>
