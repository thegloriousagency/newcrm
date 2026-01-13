<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_key_same_payload_returns_same_response_without_duplicate()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'client-create-' . uniqid();

        $payload = [
            'name' => 'Acme Corp',
            'type' => ClientType::COMPANY->value,
            'status' => ClientStatus::ACTIVE->value,
        ];

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $response1->assertStatus(201);
        $clientId = $response1->json('data.id');

        // Verify client created
        $this->assertDatabaseHas('clients', [
            'id' => $clientId,
            'name' => 'Acme Corp',
        ]);

        // Second request with same key and payload
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $response2->assertStatus(201);
        $this->assertEquals($clientId, $response2->json('data.id'));

        // Verify no duplicate created
        $this->assertDatabaseCount('clients', 1);

        // Verify response bodies are identical
        $this->assertEquals($response1->getContent(), $response2->getContent());
    }

    public function test_same_key_different_payload_returns_409_conflict()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'client-create-' . uniqid();

        // First request
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', [
                'name' => 'Acme Corp',
                'type' => ClientType::COMPANY->value,
            ]);

        $response1->assertStatus(201);

        // Second request with same key but different payload
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', [
                'name' => 'Different Corp',
                'type' => ClientType::INDIVIDUAL->value,
            ]);

        $response2->assertStatus(409);
        $response2->assertJson([
            'code' => 'IDEMPOTENCY_KEY_REUSED',
            'status' => 409,
        ]);
        $this->assertStringContainsString('different request payload', $response2->json('message'));

        // Verify no additional client created
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_different_keys_create_new_records()
    {
        $user = User::factory()->create();

        $payload = [
            'name' => 'Test Client',
            'type' => ClientType::COMPANY->value,
        ];

        // First request with key1
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', 'key-' . uniqid())
            ->postJson('/api/v1/clients', $payload);

        $response1->assertStatus(201);

        // Second request with key2
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', 'key-' . uniqid())
            ->postJson('/api/v1/clients', $payload);

        $response2->assertStatus(201);

        // Verify both clients created
        $this->assertDatabaseCount('clients', 2);
        $this->assertNotEquals($response1->json('data.id'), $response2->json('data.id'));
    }

    public function test_idempotency_keys_are_user_isolated()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $idempotencyKey = 'shared-key-' . uniqid();

        $payload = [
            'name' => 'Test Client',
            'type' => ClientType::COMPANY->value,
        ];

        // User A creates client with key
        $responseA = $this->actingAs($userA, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $responseA->assertStatus(201);

        // User B uses same key - should create new client
        $responseB = $this->actingAs($userB, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', $payload);

        $responseB->assertStatus(201);

        // Verify both clients created (not idempotent across users)
        $this->assertDatabaseCount('clients', 2);
        $this->assertNotEquals($responseA->json('data.id'), $responseB->json('data.id'));
    }

    public function test_request_without_idempotency_key_proceeds_normally()
    {
        $user = User::factory()->create();

        $response1 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', [
                'name' => 'Client 1',
                'type' => ClientType::COMPANY->value,
            ]);

        $response1->assertStatus(201);

        // Second request without key should create new client
        $response2 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/clients', [
                'name' => 'Client 2',
                'type' => ClientType::COMPANY->value,
            ]);

        $response2->assertStatus(201);

        // Both clients created
        $this->assertDatabaseCount('clients', 2);
    }

    public function test_idempotency_key_too_short_returns_400()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', 'short')
            ->postJson('/api/v1/clients', [
                'name' => 'Test Client',
                'type' => ClientType::COMPANY->value,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'code' => 'INVALID_IDEMPOTENCY_KEY',
            'status' => 400,
        ]);
    }

    public function test_idempotency_key_too_long_returns_400()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', str_repeat('a', 256))
            ->postJson('/api/v1/clients', [
                'name' => 'Test Client',
                'type' => ClientType::COMPANY->value,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'code' => 'INVALID_IDEMPOTENCY_KEY',
        ]);
    }

    public function test_idempotency_stores_validation_errors()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'validation-' . uniqid();

        // First request with validation error
        $response1 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', [
                // Missing required 'name' field
                'type' => ClientType::COMPANY->value,
            ]);

        $response1->assertStatus(422);

        // Second request with same key and payload
        $response2 = $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', [
                'type' => ClientType::COMPANY->value,
            ]);

        $response2->assertStatus(422);
        $this->assertEquals($response1->getContent(), $response2->getContent());

        // Verify no client created
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_idempotency_key_stored_in_database()
    {
        $user = User::factory()->create();
        $idempotencyKey = 'db-test-' . uniqid();

        $this->actingAs($user, 'sanctum')
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/clients', [
                'name' => 'Test Client',
                'type' => ClientType::COMPANY->value,
            ]);

        $this->assertDatabaseHas('idempotency_keys', [
            'user_id' => $user->id,
            'key' => $idempotencyKey,
            'method' => 'POST',
            'response_status' => 201,
        ]);

        $storedKey = IdempotencyKey::where('key', $idempotencyKey)->first();
        $this->assertNotNull($storedKey->expires_at);
        $this->assertTrue($storedKey->expires_at->isFuture());
    }
}
