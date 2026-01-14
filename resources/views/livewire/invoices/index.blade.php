<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-gray-900">Invoices</h2>
        @can('create', \App\Domain\Billing\Models\Invoice::class)
            <a href="{{ route('invoices.create') }}" wire:navigate>
                <x-button>Create Invoice</x-button>
            </a>
        @endcan
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <div class="text-sm text-gray-500">Total Invoiced</div>
            <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $this->summary['total_invoiced'] }}</div>
            <div class="mt-1 text-xs text-gray-400">{{ $this->summary['count_issued'] }} issued</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <div class="text-sm text-gray-500">Total Paid</div>
            <div class="mt-1 text-2xl font-semibold text-green-600">{{ $this->summary['total_paid'] }}</div>
            <div class="mt-1 text-xs text-gray-400">{{ $this->summary['count_paid'] }} paid</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <div class="text-sm text-gray-500">Outstanding</div>
            <div class="mt-1 text-2xl font-semibold text-blue-600">{{ $this->summary['total_outstanding'] }}</div>
            <div class="mt-1 text-xs text-gray-400">{{ $this->summary['count_outstanding'] }} invoices</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4">
            <div class="text-sm text-gray-500">Overdue</div>
            <div class="mt-1 text-2xl font-semibold text-red-600">{{ $this->summary['total_overdue'] }}</div>
            <div class="mt-1 text-xs text-gray-400">{{ $this->summary['count_overdue'] }} invoices</div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex space-x-8">
            <button wire:click="$set('tab', 'all')" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm {{ $tab === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                All Invoices
            </button>
            <button wire:click="$set('tab', 'outstanding')" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm {{ $tab === 'outstanding' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Outstanding
            </button>
            <button wire:click="$set('tab', 'overdue')" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm {{ $tab === 'overdue' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Overdue
            </button>
        </nav>
    </div>

    <!-- Filters and Search -->
    <div class="">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
            <div class="flex-1">
                <input type="text" placeholder="Search invoices by number, client, or project..." class="block w-full rounded-md border-gray-300" wire:model.live.debounce.300ms="search" />
            </div>
            <div class="flex flex-wrap gap-3">
                <select class="rounded-md border-gray-300" wire:model.live="statusFilter">
                    <option value="all">All Statuses</option>
                    <option value="draft">Draft</option>
                    <option value="issued">Issued</option>
                    <option value="paid">Paid</option>
                    <option value="void">Void</option>
                </select>
                <select class="rounded-md border-gray-300" wire:model.live="billingProfileFilter">
                    <option value="">All Profiles</option>
                    @foreach ($this->billingProfiles as $profile)
                        <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                    @endforeach
                </select>
                <select class="rounded-md border-gray-300" wire:model.live="clientFilter">
                    <option value="">All Clients</option>
                    @foreach ($this->clients as $client)
                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                    @endforeach
                </select>
                <select class="rounded-md border-gray-300" wire:model.live="projectFilter">
                    <option value="">All Projects</option>
                    @foreach ($this->projects as $project)
                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                    @endforeach
                </select>
                <select class="rounded-md border-gray-300" wire:model.live="currencyFilter">
                    <option value="all">All Currencies</option>
                    <option value="USD">USD</option>
                    <option value="CAD">CAD</option>
                    <option value="EUR">EUR</option>
                    <option value="GBP">GBP</option>
                </select>
                <select class="rounded-md border-gray-300" wire:model.live="perPage">
                    <option value="20">20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <x-button variant="secondary" wire:click="resetFilters">Reset</x-button>
            </div>
        </div>

        <!-- Date Filters -->
        <div class="mt-4 flex flex-wrap gap-3">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Issue Date:</label>
                <input type="date" class="rounded-md border-gray-300 text-sm" wire:model.live="issueDateFrom" placeholder="From" />
                <span class="text-gray-400">to</span>
                <input type="date" class="rounded-md border-gray-300 text-sm" wire:model.live="issueDateTo" placeholder="To" />
            </div>
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Due Date:</label>
                <input type="date" class="rounded-md border-gray-300 text-sm" wire:model.live="dueDateFrom" placeholder="From" />
                <span class="text-gray-400">to</span>
                <input type="date" class="rounded-md border-gray-300 text-sm" wire:model.live="dueDateTo" placeholder="To" />
            </div>
        </div>
    </div>

    <x-loading />

    <!-- Desktop Table -->
    <div class="hidden md:block">
        <table class="table-auto w-full">
            <thead>
                <tr class="text-left text-sm text-gray-500">
                    <th class="py-3 cursor-pointer" wire:click="sortBy('number')">
                        Number
                        @if ($sortField === 'number')
                            <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                        @endif
                    </th>
                    <th class="py-3 cursor-pointer" wire:click="sortBy('status')">
                        Status
                        @if ($sortField === 'status')
                            <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                        @endif
                    </th>
                    <th class="py-3">Client</th>
                    <th class="py-3">Project</th>
                    <th class="py-3 cursor-pointer" wire:click="sortBy('issue_date')">
                        Issue Date
                        @if ($sortField === 'issue_date')
                            <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                        @endif
                    </th>
                    <th class="py-3 cursor-pointer" wire:click="sortBy('due_date')">
                        Due Date
                        @if ($sortField === 'due_date')
                            <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                        @endif
                    </th>
                    <th class="py-3 text-right cursor-pointer" wire:click="sortBy('total')">
                        Total
                        @if ($sortField === 'total')
                            <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                        @endif
                    </th>
                    <th class="py-3 text-right">Balance Due</th>
                    <th class="py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="text-sm text-gray-700">
                @forelse ($this->invoices as $invoice)
                    <tr class="border-t border-gray-100 hover:bg-gray-50" wire:key="invoice-row-{{ $invoice->id }}">
                        <td class="py-4">
                            <a href="{{ route('invoices.show', $invoice->id) }}" class="font-medium text-gray-900 hover:text-blue-600">
                                {{ $invoice->number }}
                            </a>
                        </td>
                        <td class="py-4">
                            <x-badge :color="$this->statusBadgeColor($invoice->status)">
                                {{ ucfirst($invoice->status->value ?? $invoice->status) }}
                            </x-badge>
                        </td>
                        <td class="py-4">
                            @if ($invoice->client)
                                <a href="{{ route('clients.show', $invoice->client->id) }}" class="text-gray-900 hover:text-blue-600">
                                    {{ $invoice->client->name }}
                                </a>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="py-4">
                            @if ($invoice->project)
                                <a href="{{ route('projects.show', $invoice->project->id) }}" class="text-gray-900 hover:text-blue-600">
                                    {{ $invoice->project->name }}
                                </a>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="py-4">
                            {{ $invoice->issue_date?->format('M d, Y') ?? '—' }}
                        </td>
                        <td class="py-4">
                            {{ $invoice->due_date?->format('M d, Y') ?? '—' }}
                        </td>
                        <td class="py-4 text-right font-medium">
                            {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}
                        </td>
                        <td class="py-4 text-right font-medium {{ $invoice->balance_due > 0 ? 'text-red-600' : 'text-green-600' }}">
                            {{ $invoice->currency }} {{ number_format($invoice->balance_due, 2) }}
                        </td>
                        <td class="py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('invoices.show', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 text-sm">
                                    View
                                </a>
                                @if ($invoice->isEditable())
                                    <a href="{{ route('invoices.edit', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 text-sm">
                                        Edit
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <x-empty-state title="No invoices found" description="Try adjusting your search or filters.">
                                @can('create', \App\Domain\Billing\Models\Invoice::class)
                                    <a href="{{ route('invoices.create') }}" wire:navigate>
                                        <x-button>Create Invoice</x-button>
                                    </a>
                                @endcan
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Mobile Cards -->
    <div class="space-y-4 md:hidden">
        @forelse ($this->invoices as $invoice)
            <div class="border border-gray-100 rounded-lg p-4" wire:key="invoice-card-{{ $invoice->id }}">
                <div class="flex items-start justify-between mb-3">
                    <a href="{{ route('invoices.show', $invoice->id) }}" class="text-base font-semibold text-gray-900">
                        {{ $invoice->number }}
                    </a>
                    <x-badge :color="$this->statusBadgeColor($invoice->status)">
                        {{ ucfirst($invoice->status->value ?? $invoice->status) }}
                    </x-badge>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Client:</span>
                        @if ($invoice->client)
                            <a href="{{ route('clients.show', $invoice->client->id) }}" class="text-gray-900 hover:text-blue-600">
                                {{ $invoice->client->name }}
                            </a>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Project:</span>
                        @if ($invoice->project)
                            <a href="{{ route('projects.show', $invoice->project->id) }}" class="text-gray-900 hover:text-blue-600">
                                {{ $invoice->project->name }}
                            </a>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Issue Date:</span>
                        <span class="text-gray-900">{{ $invoice->issue_date?->format('M d, Y') ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Due Date:</span>
                        <span class="text-gray-900">{{ $invoice->due_date?->format('M d, Y') ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t">
                        <span class="text-gray-500 font-medium">Total:</span>
                        <span class="text-gray-900 font-medium">{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 font-medium">Balance Due:</span>
                        <span class="font-medium {{ $invoice->balance_due > 0 ? 'text-red-600' : 'text-green-600' }}">
                            {{ $invoice->currency }} {{ number_format($invoice->balance_due, 2) }}
                        </span>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 text-sm">
                            View
                        </a>
                        @if ($invoice->isEditable())
                            <a href="{{ route('invoices.edit', $invoice->id) }}" class="text-blue-600 hover:text-blue-700 text-sm">
                                Edit
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <x-empty-state title="No invoices found" description="Try adjusting your search or filters.">
                @can('create', \App\Domain\Billing\Models\Invoice::class)
                    <a href="{{ route('invoices.create') }}" wire:navigate>
                        <x-button>Create Invoice</x-button>
                    </a>
                @endcan
            </x-empty-state>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-4">
        {{ $this->invoices->links() }}
    </div>
</div>
