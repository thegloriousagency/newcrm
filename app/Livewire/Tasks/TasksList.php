<?php

namespace App\Livewire\Tasks;

use App\Domain\Project\Models\Project;
use App\Domain\Task\Queries\TaskListQuery;
use App\Domain\Task\Services\TaskService;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class TasksList extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $view = 'all';
    public ?string $status = null;
    public ?string $filterPriority = null;
    public ?int $filterProject = null;
    public ?string $dueFrom = null;
    public ?string $dueTo = null;
    public bool $overdueOnly = false;
    public string $search = '';
    public string $sortBy = '';
    public string $sortDir = 'asc';
    public int $perPage = 15;
    public ?int $confirmingDeleteId = null;
    public bool $selectPage = false;
    public array $selected = [];
    public string $bulkAction = '';
    public ?string $bulkStatus = null;
    public ?string $bulkPriority = null;
    public ?string $bulkProject = null;

    protected array $sortableFields = ['due_date', 'priority', 'status', 'created_at', 'title'];

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => null],
        'filterPriority' => ['except' => null],
        'filterProject' => ['except' => null],
        'dueFrom' => ['except' => null],
        'dueTo' => ['except' => null],
        'overdueOnly' => ['except' => false],
        'sortBy' => ['except' => ''],
        'sortDir' => ['except' => 'asc'],
        'perPage' => ['except' => 15],
    ];

    public function mount(string $view = 'all', ?string $status = null, ?string $sortBy = null, ?string $sortDir = null): void
    {
        $this->view = $view;

        if ($status !== null) {
            $this->status = $status;
        }

        if ($sortBy !== null) {
            $this->sortBy = $sortBy;
        }

        if ($sortDir !== null) {
            $this->sortDir = $sortDir;
        }

        $this->applyViewDefaults();
    }

    public function updatingSearch(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedFilterPriority(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedFilterProject(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedDueFrom(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedDueTo(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedOverdueOnly(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedSortDir(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedPage(): void
    {
        $this->resetSelection();
    }

    public function openEdit(int $id): void
    {
        $task = Task::findOrFail($id);
        $this->authorize('update', $task);

        $this->dispatch('openTaskForm', taskId: $id);
    }

    public function updatedSelectPage(): void
    {
        $this->selected = $this->selectPage
            ? $this->tasks->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->all()
            : [];
    }

    public function updatedSelected(): void
    {
        $this->selectPage = count($this->selected) > 0
            && count($this->selected) === $this->tasks->count();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->sortableFields, true)) {
            return;
        }

        if ($this->sortBy === $field) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
            return;
        }

        $this->sortBy = $field;
        $this->sortDir = 'asc';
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

    public function completeTask(int $id): void
    {
        $task = Task::findOrFail($id);
        app(TaskService::class)->complete(auth()->user(), $task);
        session()->flash('message', 'Task marked as completed');
    }

    public function reopenTask(int $id): void
    {
        $task = Task::findOrFail($id);
        app(TaskService::class)->reopen(auth()->user(), $task);
        session()->flash('message', 'Task reopened');
    }

    public function applyBulkAction(): void
    {
        if (empty($this->selected) || $this->bulkAction === '') {
            session()->flash('error', 'Select tasks and a bulk action first.');
            return;
        }

        if ($this->bulkAction === 'delete') {
            $this->dispatch('open-modal', 'confirm-task-bulk-delete');
            return;
        }

        $this->runBulkAction($this->bulkAction);
    }

    public function confirmBulkDelete(): void
    {
        $this->runBulkAction('delete');
        $this->dispatch('close-modal', 'confirm-task-bulk-delete');
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'status',
            'filterPriority',
            'filterProject',
            'dueFrom',
            'dueTo',
            'overdueOnly',
            'sortBy',
            'sortDir',
            'perPage',
        ]);
        $this->applyViewDefaults();
        $this->resetSelection();
        $this->resetPage();
    }

    #[Computed]
    public function projects(): Collection
    {
        return Project::accessibleTo(auth()->user())
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function tasks()
    {
        $filters = [
            'view' => $this->view,
            'status' => $this->status,
            'priority' => $this->filterPriority,
            'project_id' => $this->filterProject,
            'overdue_only' => $this->overdueOnly,
            'due_from' => $this->dueFrom,
            'due_to' => $this->dueTo,
            'search' => $this->search,
            'sort_by' => $this->sortBy,
            'sort_dir' => $this->sortDir,
        ];

        return TaskListQuery::for(auth()->user(), $filters, true)
            ->builder()
            ->paginate($this->perPage);
    }

    public function priorityLabel(?TaskPriority $priority): string
    {
        return $priority?->label() ?? 'None';
    }

    public function dueDateLabel(Task $task): ?string
    {
        if (! $task->due_date) {
            return null;
        }

        if ($task->due_date->isToday()) {
            return 'Today';
        }

        if ($task->due_date->isTomorrow()) {
            return 'Tomorrow';
        }

        return $task->due_date->toFormattedDateString();
    }

    public function dueDateColor(Task $task): string
    {
        if ($task->is_overdue) {
            return 'red';
        }

        if ($task->due_date?->isToday()) {
            return 'yellow';
        }

        if ($task->due_date?->isTomorrow()) {
            return 'blue';
        }

        return 'gray';
    }

    public function emptyStateTitle(): string
    {
        return match ($this->view) {
            'inbox' => 'Inbox is empty',
            'today' => 'Nothing due today',
            'upcoming' => 'No upcoming tasks',
            'completed' => 'No completed tasks',
            default => 'No tasks match your filters',
        };
    }

    public function emptyStateDescription(): string
    {
        return match ($this->view) {
            'inbox' => 'Capture new tasks to keep your inbox flowing.',
            'today' => 'Great job staying on top of things.',
            'upcoming' => 'You are clear for the next week.',
            'completed' => 'Completed tasks will show up here.',
            default => 'Try adjusting your search or filters.',
        };
    }

    #[On('taskSaved')]
    #[On('taskCreated')]
    public function refreshList(): void
    {
        $this->resetSelection();
    }

    public function activeFiltersCount(): int
    {
        $count = 0;

        if ($this->search !== '') {
            $count++;
        }

        if ($this->view === 'all' && $this->status && $this->status !== 'open') {
            $count++;
        }

        if ($this->filterPriority && $this->filterPriority !== 'all') {
            $count++;
        }

        if ($this->filterProject) {
            $count++;
        }

        if ($this->dueFrom) {
            $count++;
        }

        if ($this->dueTo) {
            $count++;
        }

        if ($this->overdueOnly) {
            $count++;
        }

        return $count;
    }

    protected function applyViewDefaults(): void
    {
        if ($this->view === 'inbox') {
            $this->status = TaskStatus::INBOX->value;
            $this->sortBy = $this->sortBy ?: 'created_at';
            $this->sortDir = $this->sortDir ?: 'desc';
            return;
        }

        if ($this->view === 'today') {
            $this->status = $this->status ?? null;
            $this->sortBy = $this->sortBy ?: '';
            $this->sortDir = $this->sortDir ?: 'desc';
            return;
        }

        if ($this->view === 'upcoming') {
            $this->status = $this->status ?? null;
            $this->sortBy = $this->sortBy ?: '';
            $this->sortDir = $this->sortDir ?: 'asc';
            return;
        }

        if ($this->view === 'completed') {
            $this->status = TaskStatus::COMPLETED->value;
            $this->sortBy = $this->sortBy ?: '';
            $this->sortDir = $this->sortDir ?: 'desc';
            return;
        }

        $this->status = $this->status ?? 'open';
        $this->sortBy = $this->sortBy ?: '';
        $this->sortDir = $this->sortDir ?: 'desc';
    }

    protected function runBulkAction(string $action): void
    {
        $service = app(TaskService::class);
        $user = auth()->user();
        $taskIds = array_map('intval', $this->selected);

        switch ($action) {
            case 'complete':
                $service->bulkComplete($user, $taskIds);
                session()->flash('message', 'Selected tasks marked as completed.');
                break;
            case 'delete':
                $service->bulkDelete($user, $taskIds);
                session()->flash('message', 'Selected tasks deleted.');
                break;
            case 'status':
                if (! $this->bulkStatus) {
                    session()->flash('error', 'Select a status for the bulk update.');
                    return;
                }
                $service->bulkStatus($user, $taskIds, $this->bulkStatus);
                session()->flash('message', 'Selected tasks updated.');
                break;
            case 'priority':
                if (! $this->bulkPriority) {
                    session()->flash('error', 'Select a priority for the bulk update.');
                    return;
                }
                $service->bulkPriority($user, $taskIds, $this->bulkPriority);
                session()->flash('message', 'Selected tasks updated.');
                break;
            case 'project':
                $projectId = null;
                if ($this->bulkProject && $this->bulkProject !== 'none') {
                    $projectId = (int) $this->bulkProject;
                }
                $service->bulkMoveProject($user, $taskIds, $projectId);
                session()->flash('message', 'Selected tasks updated.');
                break;
        }

        $this->resetSelection();
        $this->bulkAction = '';
        $this->bulkStatus = null;
        $this->bulkPriority = null;
        $this->bulkProject = null;
    }

    protected function resetSelection(): void
    {
        $this->selectPage = false;
        $this->selected = [];
    }

    public function render()
    {
        return view('livewire.tasks.tasks-list');
    }
}
