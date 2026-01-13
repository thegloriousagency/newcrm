<?php

namespace Tests\Feature\Tasks;

use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Task\Queries\TaskListQuery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskListQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_scopes_tasks_to_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->create(['user_id' => $user->id]);
        Task::factory()->create(['user_id' => $otherUser->id]);

        $tasks = TaskListQuery::for($user, [
            'view' => 'all',
            'status' => 'all',
        ])->builder()->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->every(fn ($task) => $task->user_id === $user->id));
    }

    public function test_overdue_filter_excludes_null_and_completed(): void
    {
        $user = User::factory()->create();

        Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::TODO,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::COMPLETED,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::TODO,
            'due_date' => null,
        ]);

        $tasks = TaskListQuery::for($user, [
            'view' => 'all',
            'status' => 'open',
            'overdue_only' => true,
        ])->builder()->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->first()->due_date->isPast());
    }

    public function test_due_date_range_is_inclusive(): void
    {
        $user = User::factory()->create();

        $inRange = Task::factory()->create([
            'user_id' => $user->id,
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        Task::factory()->create([
            'user_id' => $user->id,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $tasks = TaskListQuery::for($user, [
            'view' => 'all',
            'status' => 'all',
            'due_from' => now()->addDay()->toDateString(),
            'due_to' => now()->addDays(2)->toDateString(),
        ])->builder()->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->first()->is($inRange));
    }

    public function test_due_date_sort_places_nulls_last(): void
    {
        $user = User::factory()->create();

        Task::factory()->create([
            'user_id' => $user->id,
            'due_date' => null,
        ]);

        Task::factory()->create([
            'user_id' => $user->id,
            'due_date' => now()->addDay()->toDateString(),
        ]);

        $tasks = TaskListQuery::for($user, [
            'view' => 'all',
            'status' => 'all',
            'sort_by' => 'due_date',
            'sort_dir' => 'asc',
        ])->builder()->get();

        $this->assertNull($tasks->last()->due_date);
    }
}
