<?php

namespace App\Observers;

use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Shared\Models\Activity;
use App\Domain\Task\Models\Task;

class TaskObserver
{
    public function created(Task $task): void
    {
        $causerId = auth()->id();
        if (! $causerId) {
            return;
        }

        Activity::create([
            'type' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'causer_id' => $causerId,
            'description' => "Task '{$task->title}' was created",
            'properties' => [
                'attributes' => $task->toArray(),
            ],
        ]);
    }

    public function updated(Task $task): void
    {
        if (! $task->wasChanged()) {
            return;
        }

        $causerId = auth()->id();
        if (! $causerId) {
            return;
        }

        if ($task->wasChanged('status') && $task->status === TaskStatus::COMPLETED) {
            Activity::create([
                'type' => 'completed',
                'subject_type' => Task::class,
                'subject_id' => $task->id,
                'causer_id' => $causerId,
                'description' => "Task '{$task->title}' was completed",
                'properties' => [
                    'old' => $task->getOriginal(),
                    'attributes' => $task->getChanges(),
                ],
            ]);
        }

        Activity::create([
            'type' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'causer_id' => $causerId,
            'description' => "Task '{$task->title}' was updated",
            'properties' => [
                'old' => $task->getOriginal(),
                'attributes' => $task->getChanges(),
            ],
        ]);
    }

    public function deleted(Task $task): void
    {
        $causerId = auth()->id();
        if (! $causerId) {
            return;
        }

        Activity::create([
            'type' => 'deleted',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'causer_id' => $causerId,
            'description' => "Task '{$task->title}' was deleted",
        ]);
    }
}
