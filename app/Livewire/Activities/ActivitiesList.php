<?php

namespace App\Livewire\Activities;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ActivitiesList extends Component
{
    use WithPagination;

    public string $subjectType = 'all';
    public string $userId = 'all';
    public int $perPage = 15;

    public function updatedSubjectType(): void
    {
        $this->resetPage();
    }

    public function updatedUserId(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function activities()
    {
        return Activity::query()
            ->with('causer')
            ->when($this->subjectType !== 'all', fn ($query) => $query->where('subject_type', $this->subjectType))
            ->when($this->userId !== 'all', fn ($query) => $query->where('causer_id', $this->userId))
            ->latest()
            ->paginate($this->perPage);
    }

    public function subjectUrl(Activity $activity): ?string
    {
        return match ($activity->subject_type) {
            Client::class => route('clients.show', $activity->subject_id),
            Project::class => route('projects.show', $activity->subject_id),
            default => null,
        };
    }

    public function render()
    {
        return view('livewire.activities.activities-list');
    }
}
