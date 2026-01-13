<div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Total Clients</p>
<p class="text-2xl font-semibold text-gray-900">{{ $this->stats['total_clients'] }}</p>
</div>
<div class="rounded-full bg-blue-50 p-3 text-blue-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H3v-2a4 4 0 014-4h1m4-4a4 4 0 100-8 4 4 0 000 8zm6 4a3 3 0 100-6 3 3 0 000 6z" />
</svg>
</div>
</div>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Active Projects</p>
<p class="text-2xl font-semibold text-gray-900">{{ $this->stats['active_projects'] }}</p>
</div>
<div class="rounded-full bg-green-50 p-3 text-green-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m2 8H7a2 2 0 01-2-2V6a2 2 0 012-2h5l5 5v9a2 2 0 01-2 2z" />
</svg>
</div>
</div>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Completed Projects</p>
<p class="text-2xl font-semibold text-gray-900">{{ $this->stats['completed_projects'] }}</p>
</div>
<div class="rounded-full bg-gray-100 p-3 text-gray-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
</svg>
</div>
</div>
</div>
<div class="bg-white shadow rounded-lg p-6">
<div class="flex items-center justify-between">
<div>
<p class="text-sm text-gray-500">Total Activities</p>
<p class="text-2xl font-semibold text-gray-900">{{ $this->stats['total_activities'] }}</p>
</div>
<div class="rounded-full bg-yellow-50 p-3 text-yellow-600">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>
</div>
</div>
</div>
</div>
