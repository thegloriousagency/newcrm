<?php

namespace App\Livewire\Tasks;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class TaskForm extends Component
{
    use AuthorizesRequests;

    public ?int $taskId = null;
    public string $title = '';
    public ?string $description = null;
    public string $status = TaskStatus::TODO->value;
    public string $priority = TaskPriority::NONE->value;
    public ?int $projectId = null;
    public ?string $dueDate = null;
    public ?string $startDate = null;
    public string $tagsInput = '';

    #[On('openTaskForm')]
    public function open(?int $taskId = null, ?string $status = null): void
    {
        $this->resetErrorBag();
        $this->resetValidation();

        if ($taskId) {
            $task = Task::findOrFail($taskId);
            $this->authorize('update', $task);

            $this->taskId = $task->id;
            $this->title = $task->title;
            $this->description = $task->description;
            $this->status = $task->status?->value ?? TaskStatus::TODO->value;
            $this->priority = $task->priority?->value ?? TaskPriority::NONE->value;
            $this->projectId = $task->project_id;
            $this->dueDate = $task->due_date?->toDateString();
            $this->startDate = $task->start_date?->toDateString();
            $this->tagsInput = $task->tags ? implode(', ', $task->tags) : '';
        } else {
            $this->taskId = null;
            $this->title = '';
            $this->description = null;
            $this->status = $status ?? TaskStatus::TODO->value;
            $this->priority = TaskPriority::NONE->value;
            $this->projectId = null;
            $this->dueDate = null;
            $this->startDate = null;
            $this->tagsInput = '';
        }

        $this->dispatch('open-modal', 'task-form');
    }

    public function save(): void
    {
        $validated = $this->validate($this->rules());

        $tags = $this->parseTags($this->tagsInput);

        if ($this->taskId) {
            $task = Task::findOrFail($this->taskId);
            $this->authorize('update', $task);

            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'project_id' => $validated['projectId'],
                'due_date' => $validated['dueDate'],
                'start_date' => $validated['startDate'],
                'completed_at' => $validated['status'] === TaskStatus::COMPLETED->value ? now() : null,
                'tags' => $tags,
            ]);

            session()->flash('message', 'Task updated successfully.');
        } else {
            Task::create([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'project_id' => $validated['projectId'],
                'due_date' => $validated['dueDate'],
                'start_date' => $validated['startDate'],
                'completed_at' => $validated['status'] === TaskStatus::COMPLETED->value ? now() : null,
                'tags' => $tags,
            ]);

            session()->flash('message', 'Task created successfully.');
        }

        $this->dispatch('close-modal', 'task-form');
        $this->dispatch('taskSaved');
    }

    public function cancel(): void
    {
        $this->dispatch('close-modal', 'task-form');
    }

    #[Computed]
    public function projects(): Collection
    {
        return Project::accessibleTo(auth()->user())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', new Enum(TaskStatus::class)],
            'priority' => ['required', new Enum(TaskPriority::class)],
            'projectId' => ['nullable', $this->projectRule()],
            'dueDate' => ['nullable', 'date'],
            'startDate' => ['nullable', 'date', 'before_or_equal:dueDate'],
        ];
    }

    protected function projectRule(): \Illuminate\Validation\Rules\Exists
    {
        $user = auth()->user();

        return Rule::exists('projects', 'id')->whereIn(
            'id',
            Project::accessibleTo($user)->select('projects.id')
        );
    }

    protected function parseTags(string $input): ?array
    {
        $tags = collect(explode(',', $input))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return empty($tags) ? null : $tags;
    }

    public function render()
    {
        return view('livewire.tasks.task-form');
    }
}
