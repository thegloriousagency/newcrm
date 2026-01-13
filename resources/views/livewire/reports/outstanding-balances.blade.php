<div class="space-y-6">
@php
$reporting = app(\App\Services\CurrencyConverter::class)->reportingCurrency(auth()->user());
@endphp
<div class="">
<div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
<div>
<p class="text-sm text-gray-500">Total Outstanding</p>
<p class="text-2xl font-semibold text-red-600"><x-money :amount="$this->totalOutstanding" :currency="$reporting" :show-indicator="false" /></p>
</div>
<label class="flex items-center gap-2 text-sm text-gray-600">
<input type="checkbox" class="rounded border-gray-300" wire:model.live="showOverdueOnly" />
 Show overdue only
 </label>
</div>
<x-loading />
<div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-3 cursor-pointer" wire:click="sort('project')">
 Project
 @if ($sortBy === 'project')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3 cursor-pointer" wire:click="sort('client')">
 Client
 @if ($sortBy === 'client')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3">Contract</th>
<th class="py-3">Paid</th>
<th class="py-3 cursor-pointer" wire:click="sort('outstanding')">
 Outstanding
 @if ($sortBy === 'outstanding')
 <span>{{ $sortDirection === 'asc' ? '^' : 'v' }}</span>
 @endif
 </th>
<th class="py-3">Progress</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($this->projects as $project)
 <tr class="border-t border-gray-100" wire:key="outstanding-row-{{ $project->id }}">
<td class="py-3">
<a href="{{ route('projects.show', $project->id) }}" class="text-blue-600 hover:text-blue-700">{{ $project->name }}</a>
</td>
<td class="py-3">{{ $project->client?->name }}</td>
<td class="py-3"><x-money :amount="$project->budget ?? 0" :currency="$project->currency" /></td>
<td class="py-3"><x-money :amount="$project->total_paid" :currency="$project->currency" /></td>
<td class="py-3 text-red-600"><x-money :amount="$project->outstanding_balance" :currency="$project->currency" /></td>
<td class="py-3">{{ number_format($project->payment_progress, 0) }}%</td>
</tr>
 @empty
 <tr>
<td colspan="6">
<x-empty-state title="No outstanding balances" description="All projects are fully paid." />
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-3 md:hidden">
 @forelse ($this->projects as $project)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="outstanding-card-{{ $project->id }}">
<div class="flex items-start justify-between">
<div>
<p class="text-sm font-medium text-gray-900">{{ $project->name }}</p>
<p class="text-xs text-gray-500">{{ $project->client?->name }}</p>
</div>
<span class="text-sm text-red-600"><x-money :amount="$project->outstanding_balance" :currency="$project->currency" /></span>
</div>
<p class="mt-2 text-xs text-gray-500">Contract: <x-money :amount="$project->budget ?? 0" :currency="$project->currency" /></p>
<p class="text-xs text-gray-500">Paid: <x-money :amount="$project->total_paid" :currency="$project->currency" /></p>
<p class="text-xs text-gray-500">Progress: {{ number_format($project->payment_progress, 0) }}%</p>
</div>
 @empty
 <x-empty-state title="No outstanding balances" description="All projects are fully paid." />
 @endforelse
 </div>
</div>
</div>
