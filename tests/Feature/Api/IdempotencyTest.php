<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    // ============================================
    // PROJECT IDEMPOTENCY TESTS
    // ============================================

    public function test_project_same_key_same_payload_no_duplicate()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        $idempotencyKey = 'project-' . uniqid();
        $payload = [
            'client_id' => $client->id,
            'name' => 'New Project',
            'status' => ProjectStatus::ACTIVE->value,
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/projects', $payload);

        $response1->assertStatus(201);
        $projectId = $response1->json('data.id');

        // Second request
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/projects', $payload);

        $response2->assertStatus(201);
        $this->assertEquals($projectId, $response2->json('data.id'));
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_project_same_key_different_payload_returns_409()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        $idempotencyKey = 'project-conflict-' . uniqid();

        // First request
        $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/projects', [
                'client_id' => $client->id,
                'name' => 'Project A',
            ]);

        // Second request with different payload
        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/projects', [
                'client_id' => $client->id,
                'name' => 'Project B',
            ]);

        $response->assertStatus(409);
        $response->assertJson(['code' => 'IDEMPOTENCY_KEY_REUSED']);
    }

    // ============================================
    // PAYMENT IDEMPOTENCY TESTS
    // ============================================

    public function test_payment_same_key_same_payload_no_duplicate()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'project_manager_id' => $user->id,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $idempotencyKey = 'payment-' . uniqid();
        $payload = [
            'amount' => 1000.00,
            'payment_date' => '2026-01-15',
            'payment_method' => 'bank_transfer',
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project->id}/payments", $payload);

        $response1->assertStatus(201);
        $paymentId = $response1->json('data.id');

        // Second request
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project->id}/payments", $payload);

        $response2->assertStatus(201);
        $this->assertEquals($paymentId, $response2->json('data.id'));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_payment_same_key_different_payload_returns_409()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'project_manager_id' => $user->id,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $idempotencyKey = 'payment-conflict-' . uniqid();

        // First request
        $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project->id}/payments", [
                'amount' => 1000.00,
                'payment_date' => '2026-01-15',
            ]);

        // Second request with different amount
        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project->id}/payments", [
                'amount' => 2000.00,
                'payment_date' => '2026-01-15',
            ]);

        $response->assertStatus(409);
        $response->assertJson(['code' => 'IDEMPOTENCY_KEY_REUSED']);
    }

    public function test_payment_different_projects_same_key_different_records()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);
        $project1 = Project::factory()->create([
            'client_id' => $client->id,
            'project_manager_id' => $user->id,
            'status' => ProjectStatus::ACTIVE,
        ]);
        $project2 = Project::factory()->create([
            'client_id' => $client->id,
            'project_manager_id' => $user->id,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $idempotencyKey = 'payment-multi-project-' . uniqid();
        $payload = [
            'amount' => 1000.00,
            'payment_date' => '2026-01-15',
        ];

        // Payment to project 1
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project1->id}/payments", $payload);

        $response1->assertStatus(201);

        // Payment to project 2 with same key (different route)
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson("/api/v1/projects/{$project2->id}/payments", $payload);

        $response2->assertStatus(201);

        // Should create 2 payments (different routes)
        $this->assertDatabaseCount('payments', 2);
    }

    // ============================================
    // TASK IDEMPOTENCY TESTS
    // ============================================

    public function test_task_same_key_same_payload_no_duplicate()
    {
        $user = User::factory()->create();

        $idempotencyKey = 'task-' . uniqid();
        $payload = [
            'title' => 'New Task',
            'status' => 'todo',
            'priority' => 'medium',
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tasks', $payload);

        $response1->assertStatus(201);
        $taskId = $response1->json('data.id');

        // Second request
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tasks', $payload);

        $response2->assertStatus(201);
        $this->assertEquals($taskId, $response2->json('data.id'));
        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_task_same_key_different_payload_returns_409()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'task-conflict-' . uniqid();

        // First request
        $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tasks', [
                'title' => 'Task A',
                'status' => 'todo',
            ]);

        // Second request with different payload
        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tasks', [
                'title' => 'Task B',
                'status' => 'in_progress',
            ]);

        $response->assertStatus(409);
        $response->assertJson(['code' => 'IDEMPOTENCY_KEY_REUSED']);
    }

    // ============================================
    // TOKEN IDEMPOTENCY TESTS
    // ============================================

    public function test_token_same_key_same_payload_no_duplicate()
    {
        $user = User::factory()->create();

        $idempotencyKey = 'token-' . uniqid();
        $payload = [
            'name' => 'Test Token',
            'abilities' => ['*'],
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tokens', $payload);

        $response1->assertStatus(201);
        $token1 = $response1->json('data.token');

        // Second request
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/tokens', $payload);

        $response2->assertStatus(201);
        $this->assertEquals($token1, $response2->json('data.token'));

        // Verify only one token created
        $this->assertEquals(1, $user->tokens()->count());
    }

    // ============================================
    // GENERAL IDEMPOTENCY BEHAVIOR TESTS
    // ============================================

    public function test_expired_idempotency_key_allows_new_request()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'expired-' . uniqid();

        $payload = [
            'name' => 'Test Client',
            'type' => ClientType::COMPANY->value,
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $response1->assertStatus(201);
        $client1Id = $response1->json('data.id');

        // Manually expire the idempotency key
        \DB::table('idempotency_keys')
            ->where('key', $idempotencyKey)
            ->update(['expires_at' => now()->subHour()]);

        // Second request with expired key (should create new client)
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $response2->assertStatus(201);
        $client2Id = $response2->json('data.id');

        // Should create second client
        $this->assertNotEquals($client1Id, $client2Id);
        $this->assertDatabaseCount('clients', 2);
    }

    public function test_idempotency_only_applies_to_post_requests()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'created_by' => $user->id,
            'name' => 'Original Name',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        $idempotencyKey = 'put-request-' . uniqid();

        // PUT request (should not use idempotency)
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->putJson("/api/v1/clients/{$client->id}", [
                'name' => 'Updated Name 1',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response1->assertOk();

        // Second PUT with same key (should update again, not return cached)
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->putJson("/api/v1/clients/{$client->id}", [
                'name' => 'Updated Name 2',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response2->assertOk();

        // Verify client was updated (idempotency not applied)
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'Updated Name 2',
        ]);
    }
}
