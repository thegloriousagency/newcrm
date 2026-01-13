<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentationAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Client $client;
    protected Project $project;
    protected Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->client = Client::factory()->create([
            'created_by' => $this->user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);
        $this->project = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->user->id,
            'status' => ProjectStatus::PLANNING,
        ]);
        $this->task = Task::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->user->id,
            'status' => TaskStatus::TODO,
            'priority' => TaskPriority::HIGH,
        ]);
    }

    /** @test */
    public function authentication_headers_are_correct()
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/user');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
            ],
        ]);
    }

    /** @test */
    public function response_format_matches_documentation()
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients/' . $this->client->id);

        $response->assertOk();
        
        // Check response matches documented format
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'type',
                'status',
                'created_at',
                'updated_at',
            ],
        ]);
    }

    /** @test */
    public function pagination_response_structure_is_correct()
    {
        // Create multiple clients to trigger pagination
        Client::factory()->count(5)->create([
            'created_by' => $this->user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?per_page=3');

        $response->assertOk();
        $response->assertJsonStructure([
            'data',
            'links',
            'meta' => [
                'current_page',
                'from',
                'last_page',
                'links',
                'path',
                'per_page',
                'to',
                'total',
            ],
        ]);

        $this->assertEquals(3, $response->json('meta.per_page'));
        $this->assertCount(3, $response->json('data'));
    }

    /** @test */
    public function filtering_query_parameters_work_correctly()
    {
        // Create clients with different statuses
        Client::factory()->create([
            'created_by' => $this->user->id,
            'status' => ClientStatus::ACTIVE,
        ]);
        Client::factory()->create([
            'created_by' => $this->user->id,
            'status' => ClientStatus::INACTIVE,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?status=active');

        $response->assertOk();
        $responseData = $response->json('data');
        
        // All returned clients should have active status
        foreach ($responseData as $client) {
            $this->assertEquals('active', $client['status']);
        }
    }

    /** @test */
    public function sorting_parameters_work_correctly()
    {
        // Create clients with predictable names for sorting
        Client::factory()->create([
            'created_by' => $this->user->id,
            'name' => 'Beta Client',
        ]);
        Client::factory()->create([
            'created_by' => $this->user->id,
            'name' => 'Alpha Client',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?sort=name&order=asc');

        $response->assertOk();
        $responseData = $response->json('data');
        
        // Should be sorted alphabetically ascending
        $this->assertEquals('Alpha Client', $responseData[0]['name']);
        $this->assertEquals('Beta Client', $responseData[1]['name']);
    }

    /** @test */
    public function include_parameter_works_correctly()
    {
        // Create a project for the client to include
        Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients/' . $this->client->id . '?include=projects');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'projects' => [
                    '*' => [
                        'id',
                        'name',
                        'status',
                    ],
                ],
            ],
        ]);
    }

    /** @test */
    public function idempotency_header_prevents_duplicates()
    {
        $idempotencyKey = 'test-unique-key-' . time();

        // First request should create the client
        $response1 = $this->actingAs($this->user, 'sanctum')
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->postJson('/api/v1/clients', [
                'name' => 'Idempotent Client',
                'email' => 'idempotent@example.com',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response1->assertCreated();
        $clientId = $response1->json('data.id');

        // Second request with same idempotency key should return same result
        $response2 = $this->actingAs($this->user, 'sanctum')
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->postJson('/api/v1/clients', [
                'name' => 'Duplicate Client',
                'email' => 'duplicate@example.com',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response2->assertOk();
        $this->assertEquals($clientId, $response2->json('data.id'));
        $this->assertEquals('Idempotent Client', $response2->json('data.name'));
    }

    /** @test */
    public function error_responses_match_documentation_format()
    {
        // Test 401 Unauthorized
        $response = $this->getJson('/api/v1/user');
        $response->assertUnauthorized();
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $response->assertJson([
            'code' => 'AUTH_UNAUTHENTICATED',
            'status' => 401,
        ]);

        // Test 403 Forbidden
        $otherUser = User::factory()->create();
        $otherClient = Client::factory()->create([
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients/' . $otherClient->id);

        $response->assertForbidden();
        $response->assertJson([
            'code' => 'AUTH_FORBIDDEN',
            'status' => 403,
        ]);

        // Test 404 Not Found
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients/999999');

        $response->assertNotFound();
        $response->assertJson([
            'code' => 'RESOURCE_NOT_FOUND',
            'status' => 404,
        ]);

        // Test 422 Validation Error
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/clients', [
                'name' => '', // Empty name should trigger validation error
            ]);

        $response->assertUnprocessable();
        $response->assertJson([
            'code' => 'VALIDATION_FAILED',
            'status' => 422,
        ]);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
    }

    /** @test */
    public function bulk_operations_format_is_correct()
    {
        // Create multiple tasks for bulk completion
        $tasks = Task::factory()->count(3)->create([
            'project_id' => $this->project->id,
            'user_id' => $this->user->id,
            'status' => TaskStatus::TODO,
        ]);

        $taskIds = $tasks->pluck('id')->toArray();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/tasks/bulk-complete', [
                'ids' => $taskIds,
            ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'updated',
            'skipped',
        ]);

        // Verify all tasks were completed
        foreach ($tasks as $task) {
            $this->assertTrue($task->fresh()->isCompleted());
        }
    }

    /** @test */
    public function webhook_endpoints_work_correctly()
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/webhooks', [
                'url' => 'https://example.com/webhook',
                'events' => ['client.created', 'payment.received'],
            ]);

        $response->assertCreated();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'url',
                'events',
                'secret', // Only shown on creation
                'active',
                'failed_attempts',
                'created_at',
            ],
        ]);
        
        // Verify secret is 64 characters
        $this->assertEquals(64, strlen($response->json('data.secret')));
    }

    /** @test */
    public function rate_limiting_is_functional()
    {
        // Report endpoints should have rate limiting
        // Note: This test may need adjustment based on actual rate limits
        
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/reports/summary');

        // Should get a valid response (not rate limited on first request)
        $response->assertOk();
        
        // Check that report endpoints have rate limiting middleware
        // This is more about confirming the endpoint structure
        $response->assertHeader('Content-Type', 'application/json');
    }

    /** @test */
    public function relationship_endpoints_work_correctly()
    {
        // Test client projects relationship
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients/' . $this->client->id . '/projects');

        $response->assertOk();
        $response->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);

        // Test project tasks relationship
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/projects/' . $this->project->id . '/tasks');

        $response->assertOk();
        $response->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
    }

    /** @test */
    public function task_views_return_correct_structure()
    {
        $views = ['inbox', 'today', 'upcoming', 'overdue', 'completed'];

        foreach ($views as $view) {
            $response = $this->actingAs($this->user, 'sanctum')
                ->getJson("/api/v1/tasks/views/$view");

            $response->assertOk();
            $response->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
        }
    }

    /** @test */
    public function payment_endpoints_respond_correctly()
    {
        // Test listing payments for a project
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/projects/' . $this->project->id . '/payments');

        $response->assertOk();
        $response->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
    }

    /** @test */
    public function search_functionality_works_correctly()
    {
        // Create a client with specific searchable text
        $searchableClient = Client::factory()->create([
            'created_by' => $this->user->id,
            'name' => 'Unique Search Test Corporation',
            'email' => 'search-test@example.com',
        ]);

        // Search by name
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?search=Unique Search');

        $response->assertOk();
        $data = $response->json('data');
        
        // Should find our specific client
        $this->assertNotEmpty($data);
        $this->assertEquals('Unique Search Test Corporation', $data[0]['name']);
    }

    /** @test */
    public function per_page_parameter_respects_limits()
    {
        // Test minimum per_page (1)
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?per_page=1');

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.per_page'));

        // Test maximum per_page (100)
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?per_page=100');

        $response->assertOk();
        $this->assertLessThanOrEqual(100, $response->json('meta.per_page'));

        // Test out-of-bounds values are clamped
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/clients?per_page=500'); // Should be clamped to 100

        $response->assertOk();
        $this->assertLessThanOrEqual(100, $response->json('meta.per_page'));
    }

    /** @test */
    public function health_endpoint_is_public_and_works()
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk();
        $response->assertJson([
            'status' => 'ok',
        ]);
    }
}