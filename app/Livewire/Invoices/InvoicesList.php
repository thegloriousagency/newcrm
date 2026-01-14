<?php

namespace App\Livewire\Invoices;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class InvoicesList extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'all';

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = 'all';

    #[Url]
    public ?int $billingProfileFilter = null;

    #[Url]
    public ?int $clientFilter = null;

    #[Url]
    public ?int $projectFilter = null;

    #[Url]
    public string $currencyFilter = 'all';

    #[Url]
    public ?string $issueDateFrom = null;

    #[Url]
    public ?string $issueDateTo = null;

    #[Url]
    public ?string $dueDateFrom = null;

    #[Url]
    public ?string $dueDateTo = null;

    #[Url]
    public string $sortField = 'created_at';

    #[Url]
    public string $sortDirection = 'desc';

    #[Url]
    public int $perPage = 20;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedBillingProfileFilter(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }

    public function updatedProjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCurrencyFilter(): void
    {
        $this->resetPage();
    }

    public function updatedIssueDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedIssueDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedDueDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDueDateTo(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->billingProfileFilter = null;
        $this->clientFilter = null;
        $this->projectFilter = null;
        $this->currencyFilter = 'all';
        $this->issueDateFrom = null;
        $this->issueDateTo = null;
        $this->dueDateFrom = null;
        $this->dueDateTo = null;
        $this->resetPage();
    }

    #[Computed]
    public function invoices()
    {
        $query = Invoice::query()
            ->with(['client', 'project', 'billingProfile']);

        // Apply tab-based scopes
        match ($this->tab) {
            'outstanding' => $query->outstanding(),
            'overdue' => $query->overdue(),
            default => $query, // 'all'
        };

        // Apply search
        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('number', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('project', fn ($query) => $query->where('name', 'like', "%{$this->search}%"));
            });
        }

        // Apply filters
        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->billingProfileFilter) {
            $query->where('billing_profile_id', $this->billingProfileFilter);
        }

        if ($this->clientFilter) {
            $query->where('client_id', $this->clientFilter);
        }

        if ($this->projectFilter) {
            $query->where('project_id', $this->projectFilter);
        }

        if ($this->currencyFilter !== 'all') {
            $query->where('currency', $this->currencyFilter);
        }

        if ($this->issueDateFrom) {
            $query->whereDate('issue_date', '>=', $this->issueDateFrom);
        }

        if ($this->issueDateTo) {
            $query->whereDate('issue_date', '<=', $this->issueDateTo);
        }

        if ($this->dueDateFrom) {
            $query->whereDate('due_date', '>=', $this->dueDateFrom);
        }

        if ($this->dueDateTo) {
            $query->whereDate('due_date', '<=', $this->dueDateTo);
        }

        return $query->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    #[Computed]
    public function summary()
    {
        // Build base query with filters
        $baseQuery = Invoice::query();

        if ($this->billingProfileFilter) {
            $baseQuery->where('billing_profile_id', $this->billingProfileFilter);
        }

        if ($this->clientFilter) {
            $baseQuery->where('client_id', $this->clientFilter);
        }

        if ($this->projectFilter) {
            $baseQuery->where('project_id', $this->projectFilter);
        }

        if ($this->currencyFilter !== 'all') {
            $baseQuery->where('currency', $this->currencyFilter);
        }

        if ($this->issueDateFrom) {
            $baseQuery->whereDate('issue_date', '>=', $this->issueDateFrom);
        }

        if ($this->issueDateTo) {
            $baseQuery->whereDate('issue_date', '<=', $this->issueDateTo);
        }

        if ($this->dueDateFrom) {
            $baseQuery->whereDate('due_date', '>=', $this->dueDateFrom);
        }

        if ($this->dueDateTo) {
            $baseQuery->whereDate('due_date', '<=', $this->dueDateTo);
        }

        // Calculate totals
        $issuedQuery = clone $baseQuery;
        $issuedQuery->whereIn('status', ['issued', 'paid']);
        $total_invoiced = $issuedQuery->sum('total');
        $count_issued = (clone $issuedQuery)->where('status', 'issued')->count();

        $paidQuery = clone $baseQuery;
        $paidQuery->where('status', 'paid');
        $total_paid = $paidQuery->sum('total');
        $count_paid = $paidQuery->count();

        $outstandingQuery = clone $baseQuery;
        $outstandingQuery->outstanding();
        $total_outstanding = $outstandingQuery->sum('balance_due');
        $count_outstanding = $outstandingQuery->count();

        $overdueQuery = clone $baseQuery;
        $overdueQuery->overdue();
        $total_overdue = $overdueQuery->sum('balance_due');
        $count_overdue = $overdueQuery->count();

        return [
            'total_invoiced' => number_format($total_invoiced, 2, '.', ''),
            'total_paid' => number_format($total_paid, 2, '.', ''),
            'total_outstanding' => number_format($total_outstanding, 2, '.', ''),
            'total_overdue' => number_format($total_overdue, 2, '.', ''),
            'count_issued' => $count_issued,
            'count_paid' => $count_paid,
            'count_outstanding' => $count_outstanding,
            'count_overdue' => $count_overdue,
        ];
    }

    #[Computed]
    public function billingProfiles()
    {
        return BillingProfile::orderBy('name')->get();
    }

    #[Computed]
    public function clients()
    {
        return Client::orderBy('name')->get();
    }

    #[Computed]
    public function projects()
    {
        return Project::orderBy('name')->get();
    }

    public function statusBadgeColor(string|\App\Domain\Shared\Enums\InvoiceStatus $status): string
    {
        $statusValue = $status instanceof \App\Domain\Shared\Enums\InvoiceStatus ? $status->value : $status;
        
        return match ($statusValue) {
            'draft' => 'gray',
            'issued' => 'blue',
            'paid' => 'green',
            'void' => 'red',
            default => 'gray',
        };
    }

    public function render()
    {
        return view('livewire.invoices.index');
    }
}
