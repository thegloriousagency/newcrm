<div class="space-y-6">
 @php
 $summary = $this->paymentSummary();
 @endphp
<div class="grid grid-cols-1 gap-4 md:grid-cols-4">
<div class="bg-white shadow rounded-lg p-4">
<p class="text-xs text-gray-500">Contract Price</p>
<p class="text-lg font-semibold text-gray-900"><x-money :amount="$summary['contract_price']" :currency="$project->currency" /></p>
</div>
<div class="bg-white shadow rounded-lg p-4">
<p class="text-xs text-gray-500">Total Paid</p>
<p class="text-lg font-semibold text-green-600"><x-money :amount="$summary['total_paid']" :currency="$project->currency" /></p>
</div>
<div class="bg-white shadow rounded-lg p-4">
<p class="text-xs text-gray-500">Outstanding</p>
<p class="text-lg font-semibold {{ $summary['outstanding'] > 0 ? 'text-red-600' : 'text-green-600' }}"><x-money :amount="$summary['outstanding']" :currency="$project->currency" /></p>
</div>
<div class="bg-white shadow rounded-lg p-4">
<p class="text-xs text-gray-500">Payment Progress</p>
<div class="mt-2 h-2 rounded-full bg-gray-200">
<div class="h-2 rounded-full bg-blue-600" style="width: {{ $summary['progress'] }}%"></div>
</div>
<p class="text-xs text-gray-500 mt-2">{{ $summary['progress'] }}% paid</p>
</div>
</div>
<div class="">
<div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
<div>
<h3 class="text-lg font-semibold text-gray-900">Payments</h3>
<p class="text-sm text-gray-500">Record payments received for this project.</p>
</div>
<x-button variant="secondary" wire:click="togglePaymentForm">
 {{ $showPaymentForm ? 'Hide Form' : 'Record Payment' }}
 </x-button>
</div>

 @if ($showPaymentForm)
 <form wire:submit.prevent="addPayment" class="grid grid-cols-1 gap-4 md:grid-cols-5">
<div>
<label class="text-xs text-gray-500">Amount</label>
<input type="number" step="0.01" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="amount" />
 @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-xs text-gray-500">Date</label>
<input type="date" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="payment_date" />
 @error('payment_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
 </div>
<div>
<label class="text-xs text-gray-500">Method</label>
<select class="mt-1 block w-full rounded-md border-gray-300" wire:model="payment_method">
<option value="">Select</option>
 @foreach ($this->paymentMethods() as $method)
 <option value="{{ $method }}">{{ ucwords(str_replace('_', ' ', $method)) }}</option>
 @endforeach
 </select>
</div>
<div>
<label class="text-xs text-gray-500">Reference</label>
<input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="reference_number" />
</div>
<div class="md:col-span-5">
<label class="text-xs text-gray-500">Notes</label>
<textarea rows="2" class="mt-1 block w-full rounded-md border-gray-300" wire:model.lazy="notes"></textarea>
</div>
<div class="md:col-span-5 flex items-center justify-end gap-3">
<x-button variant="secondary" type="button" wire:click="togglePaymentForm">Cancel</x-button>
<x-button type="submit">Save Payment</x-button>
</div>
</form>
 @endif

 <div class="hidden md:block">
<table class="table-auto w-full">
<thead>
<tr class="text-left text-sm text-gray-500">
<th class="py-3">Date</th>
<th class="py-3">Amount</th>
<th class="py-3">Method</th>
<th class="py-3">Reference</th>
<th class="py-3">Notes</th>
<th class="py-3 text-right">Actions</th>
</tr>
</thead>
<tbody class="text-sm text-gray-700">
 @forelse ($project->payments as $payment)
<tr class="border-t border-gray-100" wire:key="payment-row-{{ $payment->id }}">
<td class="py-3">{{ $payment->payment_date?->toDateString() }}</td>
<td class="py-3"><x-money :amount="$payment->amount" :currency="$project->currency" /></td>
<td class="py-3">{{ $payment->payment_method ? ucwords(str_replace('_', ' ', $payment->payment_method)) : '---' }}</td>
<td class="py-3">{{ $payment->reference_number ?? '---' }}</td>
<td class="py-3">{{ $payment->notes ?? '---' }}</td>
<td class="py-3 text-right">
<button class="text-red-600 hover:text-red-700" wire:click="confirmDelete({{ $payment->id }})">Delete</button>
</td>
</tr>
 @empty
 <tr>
<td colspan="6">
<x-empty-state title="No payments yet" description="Record your first payment above." />
</td>
</tr>
 @endforelse
 </tbody>
</table>
</div>
<div class="space-y-3 md:hidden">
 @forelse ($project->payments as $payment)
 <div class="border border-gray-100 rounded-lg p-4" wire:key="payment-card-{{ $payment->id }}">
<div class="flex items-start justify-between">
<div>
<p class="text-sm font-medium text-gray-900"><x-money :amount="$payment->amount" :currency="$project->currency" /></p>
<p class="text-xs text-gray-500">{{ $payment->payment_date?->toDateString() }}</p>
</div>
<button class="text-sm text-red-600" wire:click="confirmDelete({{ $payment->id }})">Delete</button>
</div>
<p class="mt-2 text-xs text-gray-500">{{ $payment->payment_method ? ucwords(str_replace('_', ' ', $payment->payment_method)) : '---' }}</p>
 @if ($payment->reference_number)
 <p class="mt-1 text-xs text-gray-500">Ref: {{ $payment->reference_number }}</p>
 @endif
 @if ($payment->notes)
 <p class="mt-2 text-xs text-gray-600">{{ $payment->notes }}</p>
 @endif
 </div>
 @empty
 <x-empty-state title="No payments yet" description="Record your first payment above." />
 @endforelse
 </div>
</div>
<x-modal name="confirm-payment-delete" :show="$confirmingDeleteId !== null">
<div class="p-6">
<h2 class="text-lg font-semibold text-gray-900">Delete payment?</h2>
<p class="mt-2 text-sm text-gray-600">This will remove the payment record.</p>
<div class="mt-6 flex justify-end gap-3">
<x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-payment-delete')" wire:click="$set('confirmingDeleteId', null)">Cancel</x-button>
<x-button variant="danger" wire:click="deletePayment">Delete</x-button>
</div>
</div>
</x-modal>
</div>
