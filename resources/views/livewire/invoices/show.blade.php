<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-2xl font-semibold text-gray-900">{{ $invoice->number }}</h2>
                    <x-badge :color="$this->statusBadgeColor($invoice->status)">
                        {{ ucfirst($invoice->status->value ?? $invoice->status) }}
                    </x-badge>
                </div>
                <p class="mt-2 text-sm text-gray-500">Billing Profile: {{ $invoice->billingProfile->name }}</p>
                @if ($invoice->client)
                    <p class="text-sm text-gray-500">
                        Client: <a href="{{ route('clients.show', $invoice->client->id) }}" class="text-blue-600 hover:text-blue-700">{{ $invoice->client->name }}</a>
                    </p>
                @endif
                @if ($invoice->project)
                    <p class="text-sm text-gray-500">
                        Project: <a href="{{ route('projects.show', $invoice->project->id) }}" class="text-blue-600 hover:text-blue-700">{{ $invoice->project->name }}</a>
                    </p>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-3">
                @php
                    $statusValue = $invoice->status instanceof \App\Domain\Shared\Enums\InvoiceStatus ? $invoice->status->value : $invoice->status;
                @endphp
                @if ($statusValue === 'draft')
                    <x-button wire:click="confirmIssue" variant="primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="confirmIssue,issue">Issue Invoice</span>
                        <span wire:loading wire:target="confirmIssue,issue">Issuing...</span>
                    </x-button>
                @endif
                @if ($statusValue === 'issued')
                    <x-button wire:click="confirmMarkPaid" variant="primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="confirmMarkPaid,markPaid">Mark as Paid</span>
                        <span wire:loading wire:target="confirmMarkPaid,markPaid">Marking...</span>
                    </x-button>
                @endif
                @if (in_array($statusValue, ['draft', 'issued']))
                    <x-button wire:click="confirmVoid" variant="danger" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="confirmVoid,void">Void Invoice</span>
                        <span wire:loading wire:target="confirmVoid,void">Voiding...</span>
                    </x-button>
                @endif

                <!-- PDF Actions -->
                @if (!$invoice->isDraft())
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($latestPdf ?? null)
                            <!-- Download PDF Button -->
                            <x-button variant="secondary" wire:click="downloadPdf" wire:loading.attr="disabled">
                                <span wire:loading.remove>Download PDF</span>
                                <span wire:loading>Downloading...</span>
                            </x-button>
                        @else
                            <!-- Generate PDF Button (Only if enabled) -->
                            @if ($pdfGenerationEnabled ?? false)
                                <x-button variant="primary" wire:click="generatePdf" wire:loading.attr="disabled">
                                    <span wire:loading.remove>Generate PDF</span>
                                    <span wire:loading>Generating...</span>
                                </x-button>
                            @else
                                <!-- PDF Generation Disabled Notice -->
                                <x-button variant="secondary" disabled>
                                    PDF Requires Server Upgrade
                                </x-button>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Error Message and Flash Message will be handled by toast notifications -->
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-4">
            <button class="pb-3 text-sm font-medium {{ $tab === 'details' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'details')">Details</button>
            <button class="pb-3 text-sm font-medium {{ $tab === 'items' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'items')">Line Items ({{ $invoice->items->count() }})</button>
            <button class="pb-3 text-sm font-medium {{ $tab === 'activity' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500' }}" wire:click="$set('tab', 'activity')">Activity</button>
        </nav>
    </div>

    @if ($tab === 'details')
        <!-- Details Tab -->
        <div class="bg-white shadow rounded-lg p-6">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-medium text-gray-500">Invoice Information</h3>
                    <dl class="mt-2 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Invoice Number:</dt>
                            <dd class="text-gray-900 font-medium">{{ $invoice->number }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Issue Date:</dt>
                            <dd class="text-gray-900">{{ $invoice->issue_date?->format('M d, Y') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Due Date:</dt>
                            <dd class="text-gray-900">{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Currency:</dt>
                            <dd class="text-gray-900">{{ $invoice->currency }}</dd>
                        </div>
                    </dl>
                </div>

                <div>
                    <h3 class="text-sm font-medium text-gray-500">Billing Information</h3>
                    <dl class="mt-2 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Billing Profile:</dt>
                            <dd class="text-gray-900">{{ $invoice->billingProfile->name }}</dd>
                        </div>
                        @if ($invoice->client)
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Client:</dt>
                                <dd class="text-gray-900">
                                    <a href="{{ route('clients.show', $invoice->client->id) }}" class="text-blue-600 hover:text-blue-700">
                                        {{ $invoice->client->name }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                        @if ($invoice->project)
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Project:</dt>
                                <dd class="text-gray-900">
                                    <a href="{{ route('projects.show', $invoice->project->id) }}" class="text-blue-600 hover:text-blue-700">
                                        {{ $invoice->project->name }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-sm font-medium text-gray-500">Financial Summary</h3>
                <dl class="mt-2 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Subtotal:</dt>
                        <dd class="text-gray-900">{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Tax ({{ number_format($invoice->tax_rate ?? 0, 2) }}%):</dt>
                        <dd class="text-gray-900">{{ $invoice->currency }} {{ number_format($invoice->tax_total, 2) }}</dd>
                    </div>
                    <div class="flex justify-between font-medium text-base pt-2 border-t">
                        <dt class="text-gray-900">Total:</dt>
                        <dd class="text-gray-900">{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</dd>
                    </div>
                    <div class="flex justify-between font-medium text-base {{ $invoice->balance_due > 0 ? 'text-red-600' : 'text-green-600' }}">
                        <dt>Balance Due:</dt>
                        <dd>{{ $invoice->currency }} {{ number_format($invoice->balance_due, 2) }}</dd>
                    </div>
                </dl>
            </div>

            @if ($invoice->notes)
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-sm font-medium text-gray-500">Notes</h3>
                    <p class="mt-2 text-sm text-gray-900 whitespace-pre-wrap">{{ $invoice->notes }}</p>
                </div>
            @endif

            @if ($invoice->client_message)
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-sm font-medium text-gray-500">Client Message</h3>
                    <p class="mt-2 text-sm text-gray-900 whitespace-pre-wrap">{{ $invoice->client_message }}</p>
                </div>
            @endif
        </div>

    @elseif ($tab === 'items')
        <!-- Line Items Tab -->
        <div class="bg-white shadow rounded-lg p-6">
            @if ($statusValue === 'draft')
                <div class="mb-4 rounded-md bg-blue-50 p-4">
                    <p class="text-sm text-blue-800">Line items can only be edited while the invoice is in draft status.</p>
                </div>
            @endif

            @if ($statusValue === 'draft')
                @can('addItems', $invoice)
                    @if (!$editingItemId)
                        <form wire:submit.prevent="addItem" class="mb-6 rounded-lg border border-gray-200 p-4 space-y-4">
                            <div class="text-sm font-medium text-gray-900">Add line item</div>
                            <div>
                                <label class="text-sm font-medium text-gray-700">Description</label>
                                <input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="itemDescription" />
                                @error('itemDescription') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex items-center gap-2 mb-2">
                                <input type="checkbox" id="itemFixedAmountToggle" wire:change="toggleItemFixedAmount" {{ $itemIsFixedAmount ? 'checked' : '' }} />
                                <label for="itemFixedAmountToggle" class="text-sm font-medium text-gray-700">Fixed amount (no quantity/price)</label>
                            </div>

                            @if (!$itemIsFixedAmount)
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="text-sm font-medium text-gray-700">Quantity</label>
                                        <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="itemQuantity" />
                                        @error('itemQuantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="text-sm font-medium text-gray-700">Unit Price</label>
                                        <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="itemUnitPrice" />
                                        @error('itemUnitPrice') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label class="text-sm font-medium text-gray-700">Fixed Amount</label>
                                    <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="itemAmount" />
                                    @error('itemAmount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div class="flex justify-end gap-2">
                                <x-button type="submit" wire:loading.attr="disabled">
                                    <span wire:loading.remove>Add Item</span>
                                    <span wire:loading>Adding...</span>
                                </x-button>
                            </div>
                        </form>
                    @else
                        <!-- Edit Form -->
                        <form wire:submit.prevent="updateItem" class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4 space-y-4">
                            <div class="flex justify-between items-center">
                                <div class="text-sm font-medium text-gray-900">Edit line item</div>
                                <button type="button" wire:click="cancelEdit" class="text-sm text-blue-600 hover:text-blue-800">Cancel</button>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-gray-700">Description</label>
                                <input type="text" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="editDescription" />
                                @error('editDescription') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex items-center gap-2 mb-2">
                                <input type="checkbox" id="fixedAmountToggle" wire:change="toggleFixedAmount" {{ $editIsFixedAmount ? 'checked' : '' }} />
                                <label for="fixedAmountToggle" class="text-sm font-medium text-gray-700">Fixed amount (no quantity/price)</label>
                            </div>

                            @if (!$editIsFixedAmount)
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="text-sm font-medium text-gray-700">Quantity</label>
                                        <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="editQuantity" />
                                        @error('editQuantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="text-sm font-medium text-gray-700">Unit Price</label>
                                        <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="editUnitPrice" />
                                        @error('editUnitPrice') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label class="text-sm font-medium text-gray-700">Fixed Amount</label>
                                    <input type="number" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300" wire:model.live="editLineTotal" />
                                    @error('editLineTotal') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div class="flex justify-end gap-2">
                                <x-button type="submit" variant="primary" wire:loading.attr="disabled">
                                    <span wire:loading.remove>Update Item</span>
                                    <span wire:loading>Updating...</span>
                                </x-button>
                            </div>
                        </form>
                    @endif
                @endcan
            @endif

            <div class="hidden md:block">
                <table class="table-auto w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 border-b">
                            <th class="py-3">Description</th>
                            <th class="py-3 text-right">Quantity</th>
                            <th class="py-3 text-right">Unit Price</th>
                            <th class="py-3 text-right">Amount</th>
                            @if ($statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice))
                                <th class="py-3 text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->items as $item)
                            <tr class="border-b border-gray-100" wire:key="item-row-{{ $item->id }}">
                                <td class="py-4">
                                    <div class="font-medium text-gray-900">{{ $item->description }}</div>
                                    @if ($item->notes)
                                        <div class="text-sm text-gray-500 mt-1">{{ $item->notes }}</div>
                                    @endif
                                </td>
                                <td class="py-4 text-right">{{ $item->isFixedAmount() ? '—' : number_format($item->quantity, 2) }}</td>
                                <td class="py-4 text-right">{{ $item->isFixedAmount() ? '—' : ($invoice->currency->value ?? $invoice->currency) . ' ' . number_format($item->unit_price, 2) }}</td>
                                <td class="py-4 text-right font-medium">{{ ($invoice->currency->value ?? $invoice->currency) }} {{ number_format($item->line_total, 2) }}</td>
                                @if ($statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice))
                                    <td class="py-4 text-right">
                                        <div class="flex gap-2 justify-end">
                                            <button type="button" wire:click="editItem({{ $item->id }})" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</button>
                                            <button type="button" wire:click="deleteItem({{ $item->id }})" class="text-red-600 hover:text-red-800 text-sm font-medium" onclick="return confirm('Are you sure you want to delete this line item?')">Delete</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice) ? '5' : '4' }}" class="py-8">
                                    <x-empty-state title="No line items" description="Add line items to this invoice." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($invoice->items->count() > 0)
                        <tfoot class="text-sm">
                            <tr class="border-t-2">
                                <td colspan="{{ $statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice) ? '4' : '3' }}" class="py-3 text-right font-medium text-gray-500">Subtotal:</td>
                                <td class="py-3 text-right font-medium">{{ ($invoice->currency->value ?? $invoice->currency) }} {{ number_format($invoice->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="{{ $statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice) ? '4' : '3' }}" class="py-2 text-right text-gray-500">Tax ({{ number_format($invoice->tax_rate ?? 0, 2) }}%):</td>
                                <td class="py-2 text-right">{{ ($invoice->currency->value ?? $invoice->currency) }} {{ number_format($invoice->tax_total, 2) }}</td>
                            </tr>
                            <tr class="border-t">
                                <td colspan="{{ $statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice) ? '4' : '3' }}" class="py-3 text-right font-semibold text-gray-900 text-base">Total:</td>
                                <td class="py-3 text-right font-semibold text-gray-900 text-base">{{ ($invoice->currency->value ?? $invoice->currency) }} {{ number_format($invoice->total, 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="space-y-4 md:hidden">
                @forelse ($invoice->items as $item)
                    <div class="border border-gray-100 rounded-lg p-4" wire:key="item-card-{{ $item->id }}">
                        <div class="flex justify-between items-start">
                            <div class="font-medium text-gray-900">{{ $item->description }}</div>
                            @if ($statusValue === 'draft' && \Illuminate\Support\Facades\Gate::check('addItems', $invoice))
                                <div class="flex gap-2">
                                    <button type="button" wire:click="editItem({{ $item->id }})" class="text-blue-600 hover:text-blue-800 text-sm">Edit</button>
                                    <button type="button" wire:click="deleteItem({{ $item->id }})" class="text-red-600 hover:text-red-800 text-sm" onclick="return confirm('Are you sure?')">Delete</button>
                                </div>
                            @endif
                        </div>
                        @if ($item->notes)
                            <div class="text-sm text-gray-500 mt-1">{{ $item->notes }}</div>
                        @endif
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Quantity:</dt>
                                <dd class="text-gray-900">{{ $item->isFixedAmount() ? '—' : number_format($item->quantity, 2) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Unit Price:</dt>
                                <dd class="text-gray-900">{{ $item->isFixedAmount() ? '—' : ($invoice->currency->value ?? $invoice->currency) . ' ' . number_format($item->unit_price, 2) }}</dd>
                            </div>
                            <div class="flex justify-between pt-2 border-t">
                                <dt class="font-medium text-gray-900">Amount:</dt>
                                <dd class="font-medium text-gray-900">{{ ($invoice->currency->value ?? $invoice->currency) }} {{ number_format($item->line_total, 2) }}</dd>
                            </div>
                        </dl>
                    </div>
                @empty
                    <x-empty-state title="No line items" description="Add line items to this invoice." />
                @endforelse

                @if ($invoice->items->count() > 0)
                    <div class="border-t-2 border-gray-200 pt-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Subtotal:</span>
                            <span class="font-medium">{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Tax ({{ number_format($invoice->tax_rate ?? 0, 2) }}%):</span>
                            <span>{{ $invoice->currency }} {{ number_format($invoice->tax_total, 2) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t text-base">
                            <span class="font-semibold text-gray-900">Total:</span>
                            <span class="font-semibold text-gray-900">{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    @else
        <!-- Activity Tab -->
        <div class="bg-white shadow rounded-lg p-6">
            <div class="space-y-4">
                @forelse ($invoice->activities as $activity)
                    <div class="flex items-start gap-4 border-b border-gray-100 pb-4" wire:key="activity-{{ $activity->id }}">
                        <div class="h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center text-sm text-gray-600">
                            {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900">{{ $this->activityTypeLabel($activity->properties['type'] ?? 'unknown') }}</p>
                            <p class="text-sm text-gray-700 mt-1">{{ $activity->description }}</p>
                            @if (isset($activity->properties['changes']))
                                <div class="mt-2 text-xs text-gray-500">
                                    @foreach ($activity->properties['changes'] as $field => $change)
                                        <div>{{ ucfirst($field) }}: {{ $change['old'] ?? 'none' }} → {{ $change['new'] }}</div>
                                    @endforeach
                                </div>
                            @endif
                            <p class="text-xs text-gray-500 mt-2">{{ $activity->causer?->name ?? 'System' }} • {{ $activity->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="No activity" description="Invoice activity will appear here." />
                @endforelse
            </div>
        </div>
    @endif

    <!-- Confirmation Modals -->
    @if ($confirmingIssue)
        <x-modal name="confirm-invoice-issue" :show="$confirmingIssue">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">Issue Invoice?</h2>
                <p class="mt-2 text-sm text-gray-600">This will finalize the invoice and make it available to the client. The invoice number and line items will be locked.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-invoice-issue')" wire:click="$set('confirmingIssue', false)">Cancel</x-button>
                    <x-button variant="primary" wire:click="issue" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="issue">Issue Invoice</span>
                        <span wire:loading wire:target="issue">Issuing...</span>
                    </x-button>
                </div>
            </div>
        </x-modal>
    @endif

    @if ($confirmingVoid)
        <x-modal name="confirm-invoice-void" :show="$confirmingVoid">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">Void Invoice?</h2>
                <p class="mt-2 text-sm text-gray-600">This will mark the invoice as void and it will no longer be collectible. This action cannot be undone.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-invoice-void')" wire:click="$set('confirmingVoid', false)">Cancel</x-button>
                    <x-button variant="danger" wire:click="void" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="void">Void Invoice</span>
                        <span wire:loading wire:target="void">Voiding...</span>
                    </x-button>
                </div>
            </div>
        </x-modal>
    @endif

    @if ($confirmingMarkPaid)
        <x-modal name="confirm-invoice-mark-paid" :show="$confirmingMarkPaid">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">Mark as Paid?</h2>
                <p class="mt-2 text-sm text-gray-600">This will mark the invoice as fully paid and set the balance due to zero.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'confirm-invoice-mark-paid')" wire:click="$set('confirmingMarkPaid', false)">Cancel</x-button>
                    <x-button variant="primary" wire:click="markPaid" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="markPaid">Mark as Paid</span>
                        <span wire:loading wire:target="markPaid">Marking...</span>
                    </x-button>
                </div>
            </div>
        </x-modal>
    @endif
</div>
