<?php

namespace App\Livewire\Clients;

use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ClientsList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all';
    public string $typeFilter = 'all';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 15;
    public ?int $confirmingDeleteId = null;

    protected array $sortableFields = ['name', 'status', 'type', 'created_at'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->sortableFields, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
            return;
        }

        $this->sortField = $field;
        $this->sortDirection = 'asc';
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
        $this->dispatch('open-modal', 'confirm-client-delete');
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        Client::findOrFail($this->confirmingDeleteId)->delete();
        $this->confirmingDeleteId = null;
        $this->dispatch('close-modal', 'confirm-client-delete');

        session()->flash('message', 'Client deleted successfully');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'typeFilter', 'sortField', 'sortDirection', 'perPage']);
        $this->resetPage();
    }

    #[Computed]
    public function clients()
    {
        $sortField = in_array($this->sortField, $this->sortableFields, true) ? $this->sortField : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return Client::query()
            ->with(['projects' => function ($query) {
                $query->select('id', 'client_id', 'name', 'logo')->limit(5);
            }])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->typeFilter !== 'all', fn ($query) => $query->where('type', $this->typeFilter))
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);
    }

    public function statusBadgeColor(?string $status): string
    {
        return match ($status) {
            ClientStatus::ACTIVE->value => 'green',
            ClientStatus::INACTIVE->value => 'yellow',
            ClientStatus::ARCHIVED->value => 'gray',
            default => 'gray',
        };
    }

    public function typeLabel(?string $type): string
    {
        return match ($type) {
            ClientType::INDIVIDUAL->value => 'Individual',
            ClientType::COMPANY->value => 'Company',
            default => 'Unknown',
        };
    }

    public function render()
    {
        return view('livewire.clients.clients-list');
    }
}
