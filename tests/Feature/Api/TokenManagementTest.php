<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_token()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => 'Zapier Integration',
                'abilities' => ['*'],
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'token',
                'abilities',
                'created_at',
            ],
        ]);

        $this->assertEquals('Zapier Integration', $response->json('data.name'));
        $this->assertEquals(['*'], $response->json('data.abilities'));
        $this->assertNotNull($response->json('data.token'));
        $this->assertStringContainsString('|', $response->json('data.token'));

        // Verify token exists in database
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'Zapier Integration',
        ]);
    }

    public function test_token_name_is_required()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'abilities' => ['*'],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_token_name_must_be_string()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => 12345,
                'abilities' => ['*'],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_token_name_has_max_length()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => str_repeat('a', 256),
                'abilities' => ['*'],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_abilities_are_optional_and_default_to_wildcard()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => 'Default Abilities Token',
            ]);

        $response->assertStatus(201);
        $this->assertEquals(['*'], $response->json('data.abilities'));
    }

    public function test_abilities_must_be_array()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => 'Test Token',
                'abilities' => 'invalid',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['abilities']);
    }

    public function test_token_appears_in_list()
    {
        $user = User::factory()->create();

        // Create a token
        $user->createToken('Test Token', ['*']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/tokens');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'abilities',
                    'last_used_at',
                    'created_at',
                ],
            ],
        ]);

        $this->assertEquals('Test Token', $response->json('data.0.name'));
    }

    public function test_plaintext_token_is_not_returned_in_list()
    {
        $user = User::factory()->create();

        // Create a token
        $user->createToken('Test Token', ['*']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/tokens');

        $response->assertOk();
        $response->assertJsonMissing(['token']);

        // Ensure the response doesn't contain the plaintext token
        $this->assertArrayNotHasKey('token', $response->json('data.0'));
    }

    public function test_user_can_only_see_their_own_tokens()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        // User A creates a token
        $userA->createToken('User A Token', ['*']);

        // User B creates a token
        $userB->createToken('User B Token', ['*']);

        // User A lists tokens
        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/tokens');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('User A Token', $response->json('data.0.name'));
    }

    public function test_user_can_delete_their_own_token()
    {
        $user = User::factory()->create();

        // Create a token
        $token = $user->createToken('Test Token', ['*']);
        $tokenId = $token->accessToken->id;

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/tokens/{$tokenId}");

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Token revoked successfully.',
        ]);

        // Verify token is deleted from database
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);
    }

    public function test_user_cannot_delete_another_users_token()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        // User B creates a token
        $tokenB = $userB->createToken('User B Token', ['*']);
        $tokenBId = $tokenB->accessToken->id;

        // User A tries to delete User B's token
        $response = $this->actingAs($userA, 'sanctum')
            ->deleteJson("/api/v1/tokens/{$tokenBId}");

        $response->assertStatus(404);
        $response->assertJson([
            'message' => 'Token not found.',
        ]);

        // Verify token still exists
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenBId,
        ]);
    }

    public function test_revoked_token_cannot_authenticate()
    {
        $user = User::factory()->create();

        // Create a token
        $token = $user->createToken('Test Token', ['*']);
        $plainTextToken = $token->plainTextToken;
        $tokenId = $token->accessToken->id;

        // Verify token works
        $response = $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->getJson('/api/v1/user');
        $response->assertOk();

        // Revoke the token
        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/tokens/{$tokenId}");

        // Try to use revoked token
        $response = $this->withHeader('Authorization', 'Bearer ' . $plainTextToken)
            ->getJson('/api/v1/user');

        $response->assertStatus(401);
    }

    public function test_token_deletion_returns_404_for_nonexistent_token()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/tokens/99999');

        $response->assertStatus(404);
        $response->assertJson([
            'message' => 'Token not found.',
        ]);
    }

    public function test_created_token_has_correct_response_structure()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tokens', [
                'name' => 'Structured Token',
                'abilities' => ['clients:read', 'projects:write'],
            ]);

        $response->assertStatus(201);

        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('name', $data);
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('abilities', $data);
        $this->assertArrayHasKey('created_at', $data);

        $this->assertEquals('Structured Token', $data['name']);
        $this->assertEquals(['clients:read', 'projects:write'], $data['abilities']);
    }

    public function test_tokens_are_listed_in_descending_order_by_creation()
    {
        $user = User::factory()->create();

        // Create multiple tokens with slight delays
        $user->createToken('Token 1', ['*']);
        sleep(1);
        $user->createToken('Token 2', ['*']);
        sleep(1);
        $user->createToken('Token 3', ['*']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/tokens');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));

        // Verify descending order (newest first)
        $this->assertEquals('Token 3', $response->json('data.0.name'));
        $this->assertEquals('Token 2', $response->json('data.1.name'));
        $this->assertEquals('Token 1', $response->json('data.2.name'));
    }
}
