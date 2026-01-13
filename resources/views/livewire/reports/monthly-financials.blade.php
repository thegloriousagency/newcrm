<div class="space-y-6">
@php
$reporting = app(\App\Services\CurrencyConverter::class)->reportingCurrency(auth()->user());
@endphp
<div class="">
<div class="flex flex-col gap-4 md:flex-row md:items-center">
<select class="rounded-md border-gray-300" wire:model.live="selectedMonth">
 @foreach ($this->months() as $value => $label)
 <option value="{{ $value }}">{{ $label }}</option>
 @endforeach
 </select>
<select class="rounded-md border-gray-300" wire:model.live="selectedYear">
 @foreach ($this->years() as $year)
 <option value="{{ $year }}">{{ $year }}</option>
 @endforeach
 </select>
</div>
<div class="grid grid-cols-1 gap-4 md:grid-cols-4">
<div class="rounded-lg bg-gray-50 p-4">
<p class="text-xs text-gray-500">Total Earned</p>
<p class="text-lg font-semibold text-gray-900"><x-money :amount="$this->summary['total']" :currency="$reporting" :show-indicator="false" /></p>
</div>
<div class="rounded-lg bg-gray-50 p-4">
<p class="text-xs text-gray-500">Payments</p>
<p class="text-lg font-semibold text-gray-900">{{ $this->summary['count'] }}</p>
</div>
<div class="rounded-lg bg-gray-50 p-4">
<p class="text-xs text-gray-500">Average Payment</p>
<p class="text-lg font-semibold text-gray-900"><x-money :amount="$this->summary['average']" :currency="$reporting" :show-indicator="false" /></p>
</div>
<div class="rounded-lg bg-gray-50 p-4">
<p class="text-xs text-gray-500">Largest Payment</p>
<p class="text-lg font-semibold text-gray-900"><x-money :amount="$this->summary['max']" :currency="$reporting" :show-indicator="false" /></p>
</div>
</div>
<x-loading />
<div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-3">Date</th>
<th class="py-3">Project</th>
<th class="py-3">Client</th>
<th class="py-3">Amount</th>
<th class="py-3">Method</th>
<th class="py-3">Reference</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($this->payments as $payment)
 <tr class="border-t border-gray-100" wire:key="monthly-payment-{{ $payment->id }}">
<td class="py-3">{{ $payment->payment_date?->toDateString() }}</td>
<td class="py-3">
<a href="{{ route('projects.show', $payment->project_id) }}" class="text-blue-600 hover:text-blue-700">{{ $payment->project?->name }}</a>
</td>
<td class="py-3">{{ $payment->project?->client?->name }}</td>
<td class="py-3"><x-money :amount="$payment->amount" :currency="$payment->project?->currency" /></td>
<td class="py-3">{{ $payment->payment_method ? ucwords(str_replace('_', ' ', $payment->payment_method)) : '---' }}</td>
<td class="py-3">{{ $payment->reference_number ?? '---' }}</td>
</tr>
 @empty
 <tr>
<td colspan="6">
<x-empty-state title="No payments found" description="Try another month or add payments." />
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-3 md:hidden">
 @forelse ($this->payments as $payment)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="monthly-payment-card-{{ $payment->id }}">
<div class="flex items-start justify-between">
<div>
<p class="text-sm font-medium text-gray-900"><x-money :amount="$payment->amount" :currency="$payment->project?->currency" /></p>
<p class="text-xs text-gray-500">{{ $payment->payment_date?->toDateString() }}</p>
</div>
<span class="text-xs text-gray-500">{{ $payment->payment_method ? ucwords(str_replace('_', ' ', $payment->payment_method)) : '---' }}</span>
</div>
<p class="mt-2 text-sm text-gray-700">{{ $payment->project?->name }}</p>
<p class="text-xs text-gray-500">{{ $payment->project?->client?->name }}</p>
</div>
 @empty
 <x-empty-state title="No payments found" description="Try another month or add payments." />
 @endforelse
 </div>
<div class="pt-4">
 {{ $this->payments->links() }}
 </div>
</div>
</div>
