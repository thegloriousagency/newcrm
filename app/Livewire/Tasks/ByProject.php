<?php

namespace App\Livewire\Tasks;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Task\Services\TaskService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ByProject extends Component
{
    use AuthorizesRequests;

    public ?int $confirmingDeleteId = null;

    public function openCreate(): void
    {
        $this->dispatch('openTaskForm', status: TaskStatus::INBOX->value);
    }

    public function openEdit(int $id): void
    {
        $task = Task::findOrFail($id);
        $this->authorize('update', $task);

        $this->dispatch('openTaskForm', taskId: $id);
    }

    public function completeTask(int $id): void
    {
        $task = Task::findOrFail($id);
        app(TaskService::class)->complete(auth()->user(), $task);
        session()->flash('message', 'Task marked as completed');
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
        $this->dispatch('open-modal', 'confirm-task-delete');
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $task = Task::findOrFail($this->confirmingDeleteId);
        app(TaskService::class)->delete(auth()->user(), $task);
        $this->confirmingDeleteId = null;
        $this->dispatch('close-modal', 'confirm-task-delete');

        session()->flash('message', 'Task deleted successfully');
    }

    #[Computed]
    public function projects(): Collection
    {
        return Project::accessibleTo(auth()->user())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function tasksByProject(): Collection
    {
        $projectIds = $this->projects->pluck('id');

        $tasks = Task::query()
            ->where('user_id', auth()->id())
            ->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED])
            ->where(function ($query) use ($projectIds) {
                $query->whereNull('project_id')
                    ->orWhereIn('project_id', $projectIds);
            })
            ->with('project:id,name')
            ->orderByRaw('due_date is null')
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return $tasks->groupBy('project_id');
    }

    public function render()
    {
        return view('livewire.tasks.by-project');
    }
}
