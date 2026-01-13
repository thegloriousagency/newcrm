<?php

namespace App\Livewire\Projects;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectsList extends Component
{
    use WithPagination;
    use RefreshesOnCurrencyChange;

    public string $search = '';
    public string $statusFilter = 'all';
    public string $priorityFilter = 'all';
    public string $clientFilter = 'all';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 15;
    public ?int $confirmingDeleteId = null;

    protected array $sortableFields = ['name', 'status', 'priority', 'budget', 'deadline', 'created_at'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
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
        $this->dispatch('open-modal', 'confirm-project-delete');
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        Project::findOrFail($this->confirmingDeleteId)->delete();
        $this->confirmingDeleteId = null;
        $this->dispatch('close-modal', 'confirm-project-delete');

        session()->flash('message', 'Project deleted successfully');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'priorityFilter', 'clientFilter', 'sortField', 'sortDirection', 'perPage']);
        $this->resetPage();
    }

    #[Computed]
    public function clients(): Collection
    {
        return Client::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function projects()
    {
        $sortField = in_array($this->sortField, $this->sortableFields, true) ? $this->sortField : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return Project::query()
            ->with('client')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('description', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%");
                });
            })
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->priorityFilter !== 'all', fn ($query) => $query->where('priority', $this->priorityFilter))
            ->when($this->clientFilter !== 'all', fn ($query) => $query->where('client_id', $this->clientFilter))
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);
    }

    public function statusBadgeColor(?string $status): string
    {
        return match ($status) {
            ProjectStatus::NOT_STARTED->value => 'blue',
            ProjectStatus::PLANNING->value => 'orange',
            ProjectStatus::AWAITING_KICKOFF->value => 'green',
            ProjectStatus::IN_PROGRESS->value => 'purple',
            ProjectStatus::IN_REVIEW->value => 'amber',
            ProjectStatus::COMPLETED->value => 'gray',
            ProjectStatus::CANCELLED->value => 'red',
            default => 'gray',
        };
    }

    public function priorityBadgeColor(?string $priority): string
    {
        return match ($priority) {
            ProjectPriority::LOW->value => 'gray',
            ProjectPriority::MEDIUM->value => 'blue',
            ProjectPriority::HIGH->value => 'yellow',
            ProjectPriority::URGENT->value => 'red',
            default => 'gray',
        };
    }

    public function render()
    {
        return view('livewire.projects.projects-list');
    }
}
