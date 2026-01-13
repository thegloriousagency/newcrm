<?php

namespace App\Domain\Task\Queries;

use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class TaskListQuery
{
    public function __construct(
        protected User $user,
        protected array $filters = [],
        protected bool $withProject = true
    ) {
    }

    public static function for(User $user, array $filters = [], bool $withProject = true): self
    {
        return new self($user, $filters, $withProject);
    }

    public function builder(): Builder
    {
        $query = Task::query()
            ->where('user_id', $this->user->id);

        if ($this->withProject) {
            $query->with('project:id,name');
        }

        $search = (string) Arr::get($this->filters, 'search', '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $this->applyViewFilters($query);

        $priority = Arr::get($this->filters, 'priority');
        if ($priority && $priority !== 'all') {
            $query->where('priority', $priority);
        }

        $projectId = Arr::get($this->filters, 'project_id');
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $overdueOnly = (bool) Arr::get($this->filters, 'overdue_only', false);
        if ($overdueOnly) {
            $query->overdue();
        } else {
            $dueFrom = Arr::get($this->filters, 'due_from');
            if ($dueFrom) {
                $query->whereDate('due_date', '>=', $dueFrom);
            }

            $dueTo = Arr::get($this->filters, 'due_to');
            if ($dueTo) {
                $query->whereDate('due_date', '<=', $dueTo);
            }
        }

        $this->applySorting($query);

        return $query;
    }

    protected function applyViewFilters(Builder $query): void
    {
        $view = (string) Arr::get($this->filters, 'view', 'all');
        $status = Arr::get($this->filters, 'status');

        if ($view === 'inbox') {
            $query->where('status', TaskStatus::INBOX);
            return;
        }

        if ($view === 'today') {
            $query->where(function ($q) {
                $q->whereDate('due_date', today())
                    ->orWhere('status', TaskStatus::IN_PROGRESS);
            });
            return;
        }

        if ($view === 'upcoming') {
            $query->whereBetween('due_date', [
                today()->addDay()->toDateString(),
                today()->addDays(7)->toDateString(),
            ])->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED]);
            return;
        }

        if ($view === 'completed') {
            $query->where('status', TaskStatus::COMPLETED);
            return;
        }

        if ($status === 'open') {
            $query->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED]);
            return;
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }
    }

    protected function applySorting(Builder $query): void
    {
        $view = (string) Arr::get($this->filters, 'view', 'all');
        $sortBy = Arr::get($this->filters, 'sort_by');
        $sortDir = Arr::get($this->filters, 'sort_dir') === 'desc' ? 'desc' : 'asc';

        if (! $sortBy) {
            $this->applyDefaultSorting($query, $view);
            return;
        }

        if ($sortBy === 'priority') {
            $order = $sortDir === 'asc'
                ? "FIELD(priority, 'none','low','medium','high','urgent')"
                : "FIELD(priority, 'urgent','high','medium','low','none')";

            $query->orderByRaw($order)->orderBy('created_at', 'desc');
            return;
        }

        if ($sortBy === 'due_date') {
            $query->orderByRaw('due_date is null')
                ->orderBy('due_date', $sortDir)
                ->orderBy('created_at', 'desc');
            return;
        }

        if ($sortBy === 'completed_at') {
            $query->orderBy('completed_at', $sortDir)
                ->orderBy('created_at', 'desc');
            return;
        }

        $query->orderBy($sortBy, $sortDir)->orderBy('created_at', 'desc');
    }

    protected function applyDefaultSorting(Builder $query, string $view): void
    {
        if ($view === 'inbox') {
            $query->orderBy('created_at', 'desc');
            return;
        }

        if ($view === 'today') {
            $query->orderByRaw("FIELD(priority, 'urgent','high','medium','low','none') DESC")
                ->orderByRaw('due_date is null')
                ->orderBy('due_date', 'asc')
                ->orderBy('created_at', 'desc');
            return;
        }

        if ($view === 'upcoming') {
            $query->orderBy('due_date', 'asc')
                ->orderBy('created_at', 'desc');
            return;
        }

        if ($view === 'completed') {
            $query->orderBy('completed_at', 'desc')
                ->orderBy('created_at', 'desc');
            return;
        }

        $query->orderByRaw('due_date is null')
            ->orderBy('due_date', 'asc')
            ->orderByRaw("FIELD(priority, 'urgent','high','medium','low','none') DESC")
            ->orderBy('created_at', 'desc');
    }
}
