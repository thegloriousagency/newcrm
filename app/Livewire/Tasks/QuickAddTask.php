<?php

namespace App\Livewire\Tasks;

use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Project\Models\Project;
use Illuminate\Validation\Rule;
use Livewire\Component;

class QuickAddTask extends Component
{
    public string $title = '';
    public ?string $dueDate = null;
    public string $priority = TaskPriority::NONE->value;
    public string $status = TaskStatus::TODO->value;
    public ?int $projectId = null;

    public function mount(?string $status = null, ?int $projectId = null): void
    {
        if ($status) {
            $this->status = $status;
        }

        if ($projectId) {
            $this->projectId = $projectId;
        }
    }

    public function setDueToday(): void
    {
        $this->dueDate = today()->toDateString();
    }

    public function setDueTomorrow(): void
    {
        $this->dueDate = today()->addDay()->toDateString();
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'dueDate' => ['nullable', 'date'],
            'priority' => ['required', 'in:'.implode(',', array_map(fn ($c) => $c->value, TaskPriority::cases()))],
            'projectId' => ['nullable', $this->projectRule()],
        ]);

        Task::create([
            'title' => $this->title,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->dueDate,
            'project_id' => $this->projectId,
        ]);

        $this->reset(['title']);
        $this->dispatch('focusQuickAdd');
        $this->dispatch('taskCreated');
        session()->flash('message', 'Task added.');
    }

    public function render()
    {
        return view('livewire.tasks.quick-add-task');
    }

    protected function projectRule(): \Illuminate\Validation\Rules\Exists
    {
        $user = auth()->user();

        return Rule::exists('projects', 'id')->whereIn(
            'id',
            Project::accessibleTo($user)->select('projects.id')
        );
    }
}
