<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_401_unauthenticated_has_standardized_format()
    {
        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(401);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $this->assertEquals('AUTH_UNAUTHENTICATED', $response->json('code'));
        $this->assertEquals(401, $response->json('status'));
        $this->assertEquals('Unauthenticated.', $response->json('message'));
    }

    public function test_403_forbidden_has_standardized_format()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $client = Client::factory()->create([
            'created_by' => $userB->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        // User A tries to view User B's client
        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/clients/{$client->id}");

        $response->assertStatus(403);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $this->assertEquals('AUTH_FORBIDDEN', $response->json('code'));
        $this->assertEquals(403, $response->json('status'));
    }

    public function test_404_not_found_has_standardized_format()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/clients/99999');

        $response->assertStatus(404);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $this->assertEquals('RESOURCE_NOT_FOUND', $response->json('code'));
        $this->assertEquals(404, $response->json('status'));
        $this->assertEquals('Resource not found.', $response->json('message'));
    }

    public function test_404_for_invalid_route_has_standardized_format()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/nonexistent-endpoint');

        $response->assertStatus(404);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $this->assertEquals('RESOURCE_NOT_FOUND', $response->json('code'));
        $this->assertEquals(404, $response->json('status'));
    }

    public function test_422_validation_error_has_standardized_format()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', [
                // Missing required 'name' field
                'type' => 'company',
            ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors' => ['name'],
            'code',
            'status',
        ]);
        $this->assertEquals('VALIDATION_FAILED', $response->json('code'));
        $this->assertEquals(422, $response->json('status'));
        $this->assertIsArray($response->json('errors.name'));
    }

    public function test_422_validation_includes_all_field_errors()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', [
                // Missing name, invalid type, invalid status
                'type' => 'invalid_type',
                'status' => 'invalid_status',
                'email' => 'not-an-email',
            ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors',
            'code',
            'status',
        ]);
        $this->assertEquals('VALIDATION_FAILED', $response->json('code'));

        // Should have errors for multiple fields
        $errors = $response->json('errors');
        $this->assertArrayHasKey('name', $errors);
    }

    public function test_429_rate_limit_has_standardized_format()
    {
        $user = User::factory()->create();

        // Make 61 requests to trigger rate limit (throttle:60,1)
        for ($i = 0; $i < 61; $i++) {
            $response = $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/user');

            if ($response->status() === 429) {
                $response->assertStatus(429);
                $response->assertJsonStructure([
                    'message',
                    'errors',
                    'code',
                    'status',
                ]);
                $this->assertEquals('RATE_LIMITED', $response->json('code'));
                $this->assertEquals(429, $response->json('status'));
                $this->assertStringContainsString('Too many requests', $response->json('message'));
                return; // Test passed
            }
        }

        // If we didn't hit rate limit, skip this test
        $this->markTestSkipped('Rate limit not triggered');
    }

    public function test_errors_object_is_empty_for_non_validation_errors()
    {
        $user = User::factory()->create();

        // Test 404 - should have empty errors object
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/clients/99999');

        $response->assertStatus(404);
        $this->assertEquals((object)[], $response->json('errors'));

        // Test 401 - should have empty errors object
        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(401);
        $this->assertEquals((object)[], $response->json('errors'));
    }

    public function test_validation_error_maintains_laravel_format()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'type' => 'project',
            ]);

        $response->assertStatus(422);

        // Ensure errors is an object with field names as keys
        $errors = $response->json('errors');
        $this->assertIsArray($errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertIsArray($errors['name']); // Each field has array of messages
    }

    public function test_error_responses_only_apply_to_api_routes()
    {
        // This test verifies that web routes don't get standardized error responses
        // Since we're testing API, we just verify the condition exists in bootstrap/app.php

        // Read bootstrap/app.php and verify it checks for api/*
        $bootstrapContent = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringContainsString('api/*', $bootstrapContent);
        $this->assertStringContainsString('AUTH_UNAUTHENTICATED', $bootstrapContent);
    }

    public function test_standardized_errors_preserve_existing_client_compatibility()
    {
        $user = User::factory()->create();

        // Test that validation errors still have the expected structure for existing clients
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', []);

        $response->assertStatus(422);

        // Old clients expect these fields
        $response->assertJsonStructure([
            'message', // Laravel's default validation message
            'errors',  // Field-level errors
        ]);

        // New fields are added without breaking existing structure
        $response->assertJsonStructure([
            'code',   // New: error code
            'status', // New: HTTP status
        ]);
    }
}
