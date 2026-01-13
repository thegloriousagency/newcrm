<?php

namespace Tests\Feature\Tasks;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Task\Services\TaskService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_delete_does_not_touch_other_users_tasks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userTask = Task::factory()->create(['user_id' => $user->id]);
        $otherTask = Task::factory()->create(['user_id' => $otherUser->id]);

        app(TaskService::class)->bulkDelete($user, [$userTask->id, $otherTask->id]);

        $this->assertSoftDeleted('tasks', ['id' => $userTask->id]);
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id, 'deleted_at' => null]);
    }

    public function test_bulk_complete_does_not_touch_other_users_tasks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userTask = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::TODO]);
        $otherTask = Task::factory()->create(['user_id' => $otherUser->id, 'status' => TaskStatus::TODO]);

        app(TaskService::class)->bulkComplete($user, [$userTask->id, $otherTask->id]);

        $this->assertDatabaseHas('tasks', ['id' => $userTask->id, 'status' => TaskStatus::COMPLETED->value]);
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id, 'status' => TaskStatus::TODO->value]);
    }

    public function test_move_to_project_requires_access(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        $project = Project::factory()->create(['project_manager_id' => $otherUser->id]);

        $this->expectException(ValidationException::class);

        app(TaskService::class)->moveToProject($user, $task, $project->id);
    }
}
