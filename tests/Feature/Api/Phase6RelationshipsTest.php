<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Tag;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_project_tasks()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);
        $tasks = Task::factory()->count(3)->create(['project_id' => $project->id, 'user_id' => $user->id]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/tasks");

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'title', 'status', 'priority'],
            ],
            'links',
            'meta',
        ]);
    }

    public function test_get_project_tasks_filters_by_status()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);
        Task::factory()->create(['project_id' => $project->id, 'user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->create(['project_id' => $project->id, 'user_id' => $user->id, 'status' => 'completed']);

        $response = $this->getJson("/api/v1/projects/{$project->id}/tasks?status=todo");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_get_project_tasks_denies_unauthorized_access()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $otherUser->id]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/tasks");

        $response->assertForbidden();
    }

    public function test_get_client_payments()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $user->id]);
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $user->id]);
        $payments = Payment::factory()->count(3)->create(['project_id' => $project->id]);

        $response = $this->getJson("/api/v1/clients/{$client->id}/payments");

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'amount', 'payment_date', 'project'],
            ],
        ]);
    }

    public function test_get_client_payments_denies_unauthorized_access()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $otherUser->id]);

        $response = $this->getJson("/api/v1/clients/{$client->id}/payments");

        $response->assertForbidden();
    }

    public function test_attach_tags_to_client()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $user->id]);
        $tags = Tag::factory()->count(2)->create();

        $response = $this->postJson("/api/v1/clients/{$client->id}/tags", [
            'tags' => $tags->pluck('name')->toArray(),
        ]);

        $response->assertOk();
        $this->assertCount(2, $client->fresh()->tags);
    }

    public function test_attach_tags_to_client_denies_unauthorized_access()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $otherUser->id]);
        $tag = Tag::factory()->create();

        $response = $this->postJson("/api/v1/clients/{$client->id}/tags", [
            'tags' => [$tag->name],
        ]);

        $response->assertForbidden();
    }

    public function test_attach_tags_to_project()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);
        $tags = Tag::factory()->count(2)->create();

        $response = $this->postJson("/api/v1/projects/{$project->id}/tags", [
            'tags' => $tags->pluck('name')->toArray(),
        ]);

        $response->assertOk();
        $this->assertCount(2, $project->fresh()->tags);
    }

    public function test_attach_tags_validates_tag_names_exist()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $user->id]);

        $response = $this->postJson("/api/v1/clients/{$client->id}/tags", [
            'tags' => ['NonExistentTag'],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tags.0']);
    }
}
