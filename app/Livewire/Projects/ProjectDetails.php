<?php

namespace App\Livewire\Projects;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ProjectDetails extends Component
{
    use RefreshesOnCurrencyChange;
    public Project $project;
    public string $selectedTab = 'overview';
    public ?int $newTeamMemberId = null;
    public string $newTeamMemberRole = 'member';

    public function mount(Project $project): void
    {
        $this->project = Project::with(['client', 'team', 'projectManager', 'activities.causer', 'payments'])
            ->withCount('notes')
            ->findOrFail($project->id);
    }

    #[Computed]
    public function users(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function openTasksCount(): int
    {
        return Task::query()
            ->where('user_id', auth()->id())
            ->where('project_id', $this->project->id)
            ->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED])
            ->count();
    }

    public function updateStatus(string $status): void
    {
        if (! in_array($status, array_column(ProjectStatus::cases(), 'value'), true)) {
            return;
        }

        $this->project->update(['status' => $status]);
        $this->project->refresh()->load(['client', 'team', 'projectManager', 'activities.causer', 'payments']);
        session()->flash('message', 'Project status updated successfully');
    }

    #[On('projectNotesUpdated')]
    public function refreshNotesCount(): void
    {
        $this->project->loadCount('notes');
    }

    public function addTeamMember(): void
    {
        $this->validate([
            'newTeamMemberId' => ['required', 'exists:users,id'],
            'newTeamMemberRole' => ['required', 'in:member,lead,observer'],
        ]);

        $this->project->team()->syncWithoutDetaching([
            $this->newTeamMemberId => ['role' => $this->newTeamMemberRole],
        ]);

        $this->project->load(['team', 'activities.causer']);
        $this->reset(['newTeamMemberId', 'newTeamMemberRole']);
        $this->newTeamMemberRole = 'member';

        session()->flash('message', 'Team member added successfully');
    }

    public function removeTeamMember(int $userId): void
    {
        $this->project->team()->detach($userId);
        $this->project->load(['team', 'activities.causer']);

        session()->flash('message', 'Team member removed successfully');
    }

    public function budgetProgress(): int
    {
        $budget = $this->project->budget ?? 0;
        if ($budget <= 0) {
            return 0;
        }

        $progress = ($this->project->actual_cost ?? 0) / $budget * 100;

        return (int) min(100, max(0, round($progress)));
    }

    public function render()
    {
        return view('livewire.projects.project-details', [
            'statusOptions' => ProjectStatus::cases(),
        ]);
    }
}
