<?php

namespace App\Domain\Task\Services;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function complete(User $user, Task $task): void
    {
        Gate::forUser($user)->authorize('update', $task);

        if ($task->status === TaskStatus::COMPLETED) {
            return;
        }

        $task->markComplete();
    }

    public function reopen(User $user, Task $task): void
    {
        Gate::forUser($user)->authorize('update', $task);

        if ($task->status !== TaskStatus::COMPLETED) {
            return;
        }

        $task->markIncomplete();
    }

    public function updateStatus(User $user, Task $task, string $status): void
    {
        Gate::forUser($user)->authorize('update', $task);

        $task->update([
            'status' => $status,
            'completed_at' => $status === TaskStatus::COMPLETED->value ? now() : null,
        ]);
    }

    public function updatePriority(User $user, Task $task, string $priority): void
    {
        Gate::forUser($user)->authorize('update', $task);

        $task->update(['priority' => $priority]);
    }

    public function moveToProject(User $user, Task $task, ?int $projectId): void
    {
        Gate::forUser($user)->authorize('update', $task);

        if ($projectId) {
            $this->assertProjectAccessible($user, $projectId);
        }

        $task->update(['project_id' => $projectId]);
    }

    public function delete(User $user, Task $task): void
    {
        Gate::forUser($user)->authorize('delete', $task);
        $task->delete();
    }

    public function bulkComplete(User $user, array $taskIds): void
    {
        $this->tasksForUser($user, $taskIds)->chunkById(100, function ($tasks) use ($user) {
            foreach ($tasks as $task) {
                $this->complete($user, $task);
            }
        });
    }

    public function bulkDelete(User $user, array $taskIds): void
    {
        $this->tasksForUser($user, $taskIds)->chunkById(100, function ($tasks) use ($user) {
            foreach ($tasks as $task) {
                $this->delete($user, $task);
            }
        });
    }

    public function bulkStatus(User $user, array $taskIds, string $status): void
    {
        $this->tasksForUser($user, $taskIds)->chunkById(100, function ($tasks) use ($user, $status) {
            foreach ($tasks as $task) {
                $this->updateStatus($user, $task, $status);
            }
        });
    }

    public function bulkPriority(User $user, array $taskIds, string $priority): void
    {
        $this->tasksForUser($user, $taskIds)->chunkById(100, function ($tasks) use ($user, $priority) {
            foreach ($tasks as $task) {
                $this->updatePriority($user, $task, $priority);
            }
        });
    }

    public function bulkMoveProject(User $user, array $taskIds, ?int $projectId): void
    {
        if ($projectId) {
            $this->assertProjectAccessible($user, $projectId);
        }

        $this->tasksForUser($user, $taskIds)->chunkById(100, function ($tasks) use ($user, $projectId) {
            foreach ($tasks as $task) {
                $this->moveToProject($user, $task, $projectId);
            }
        });
    }

    protected function tasksForUser(User $user, array $taskIds)
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $taskIds);
    }

    protected function assertProjectAccessible(User $user, int $projectId): void
    {
        $accessible = Project::accessibleTo($user)
            ->whereKey($projectId)
            ->exists();

        if (! $accessible) {
            throw ValidationException::withMessages([
                'project_id' => 'Selected project is not accessible.',
            ]);
        }
    }
}
