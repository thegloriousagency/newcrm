<?php

namespace Tests\Feature\Api;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Database\Factories\TaskFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BulkOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_update_tasks_updates_authorized_tasks()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $tasks = Task::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->postJson('/api/v1/tasks/bulk-update', [
            'items' => [
                ['id' => $tasks[0]->id, 'status' => TaskStatus::IN_PROGRESS->value],
                ['id' => $tasks[1]->id, 'priority' => TaskPriority::HIGH->value],
                ['id' => $tasks[2]->id, 'due_date' => '2026-02-01'],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'updated',
            'failed',
            'counts' => ['updated', 'failed'],
        ]);
        $response->assertJson([
            'counts' => ['updated' => 3, 'failed' => 0],
        ]);

        $this->assertEquals(TaskStatus::IN_PROGRESS->value, $tasks[0]->fresh()->status->value);
        $this->assertEquals(TaskPriority::HIGH->value, $tasks[1]->fresh()->priority->value);
        $this->assertEquals('2026-02-01', $tasks[2]->fresh()->due_date->toDateString());
    }

    public function test_bulk_update_tasks_denies_unauthorized_tasks()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $ownTask = Task::factory()->create(['user_id' => $user->id]);
        $otherTask = Task::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->postJson('/api/v1/tasks/bulk-update', [
            'items' => [
                ['id' => $ownTask->id, 'status' => TaskStatus::IN_PROGRESS->value],
                ['id' => $otherTask->id, 'status' => TaskStatus::IN_PROGRESS->value],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'counts' => ['updated' => 1, 'failed' => 1],
        ]);

        $response->assertJsonFragment([
            'id' => $otherTask->id,
            'error' => 'Not authorized to update this task.',
        ]);

        // Own task should be updated
        $this->assertEquals(TaskStatus::IN_PROGRESS->value, $ownTask->fresh()->status->value);

        // Other user's task should not be updated
        $this->assertNotEquals(TaskStatus::IN_PROGRESS->value, $otherTask->fresh()->status->value);
    }

    public function test_bulk_update_tasks_validates_limit()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $items = collect(range(1, 101))->map(fn() => [
            'id' => Task::factory()->create(['user_id' => $user->id])->id,
            'status' => TaskStatus::IN_PROGRESS->value,
        ])->toArray();

        $response = $this->postJson('/api/v1/tasks/bulk-update', [
            'items' => $items,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items']);
    }

    public function test_bulk_complete_tasks_completes_authorized_tasks()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $tasks = Task::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => TaskStatus::TODO,
        ]);

        $response = $this->postJson('/api/v1/tasks/bulk-complete', [
            'ids' => $tasks->pluck('id')->toArray(),
        ]);

        $response->assertOk();
        $response->assertJson([
            'updated' => 3,
            'skipped' => 0,
        ]);

        foreach ($tasks as $task) {
            $this->assertEquals(TaskStatus::COMPLETED->value, $task->fresh()->status->value);
            $this->assertNotNull($task->fresh()->completed_at);
        }
    }

    public function test_bulk_complete_tasks_skips_unauthorized_tasks()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $ownTask = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::TODO]);
        $otherTask = Task::factory()->create(['user_id' => $otherUser->id, 'status' => TaskStatus::TODO]);

        $response = $this->postJson('/api/v1/tasks/bulk-complete', [
            'ids' => [$ownTask->id, $otherTask->id],
        ]);

        $response->assertOk();
        $response->assertJson([
            'updated' => 1,
            'skipped' => 1,
        ]);

        $this->assertTrue($ownTask->fresh()->isCompleted());
        $this->assertFalse($otherTask->fresh()->isCompleted());
    }

    public function test_bulk_complete_tasks_skips_already_completed_tasks()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $todoTask = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::TODO]);
        $completedTask = Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::COMPLETED,
            'completed_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/tasks/bulk-complete', [
            'ids' => [$todoTask->id, $completedTask->id],
        ]);

        $response->assertOk();
        $response->assertJson([
            'updated' => 1,
            'skipped' => 1,
        ]);
    }

    public function test_bulk_status_update_projects_updates_authorized_projects()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $projects = Project::factory()->count(3)->create([
            'created_by' => $user->id,
            'status' => ProjectStatus::PLANNING,
        ]);

        $response = $this->postJson('/api/v1/projects/bulk-status', [
            'items' => [
                ['id' => $projects[0]->id, 'status' => ProjectStatus::IN_PROGRESS->value],
                ['id' => $projects[1]->id, 'status' => ProjectStatus::ON_HOLD->value],
                ['id' => $projects[2]->id, 'status' => ProjectStatus::COMPLETED->value],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'counts' => ['updated' => 3, 'failed' => 0],
        ]);

        $this->assertEquals(ProjectStatus::IN_PROGRESS->value, $projects[0]->fresh()->status->value);
        $this->assertEquals(ProjectStatus::ON_HOLD->value, $projects[1]->fresh()->status->value);
        $this->assertEquals(ProjectStatus::COMPLETED->value, $projects[2]->fresh()->status->value);
    }

    public function test_bulk_status_update_projects_denies_unauthorized_projects()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $ownProject = Project::factory()->create(['created_by' => $user->id]);
        $otherProject = Project::factory()->create(['created_by' => $otherUser->id]);

        $response = $this->postJson('/api/v1/projects/bulk-status', [
            'items' => [
                ['id' => $ownProject->id, 'status' => ProjectStatus::IN_PROGRESS->value],
                ['id' => $otherProject->id, 'status' => ProjectStatus::IN_PROGRESS->value],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'counts' => ['updated' => 1, 'failed' => 1],
        ]);

        $response->assertJsonFragment([
            'id' => $otherProject->id,
            'error' => 'Not authorized to update this project.',
        ]);
    }
}
