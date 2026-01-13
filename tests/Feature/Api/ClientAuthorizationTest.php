<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_see_their_accessible_clients_in_index()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create([
            'name' => 'Client A',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $userA->id,
        ]);

        $clientB = Client::factory()->create([
            'name' => 'Client B',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/clients');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Client A');
    }

    public function test_user_cannot_view_other_users_client()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create([
            'name' => 'Client B',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/clients/{$clientB->id}");

        $response->assertForbidden();
    }

    public function test_user_cannot_update_other_users_client()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create([
            'name' => 'Client B',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->putJson("/api/v1/clients/{$clientB->id}", [
                'name' => 'Updated Name',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_delete_other_users_client()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create([
            'name' => 'Client B',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->deleteJson("/api/v1/clients/{$clientB->id}");

        $response->assertForbidden();
    }

    public function test_user_can_view_their_own_client()
    {
        $user = User::factory()->create();

        $client = Client::factory()->create([
            'name' => 'My Client',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/clients/{$client->id}");

        $response->assertOk();
        $response->assertJsonPath('data.name', 'My Client');
    }

    public function test_user_can_update_their_own_client()
    {
        $user = User::factory()->create();

        $client = Client::factory()->create([
            'name' => 'My Client',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/clients/{$client->id}", [
                'name' => 'Updated Client',
                'type' => ClientType::COMPANY->value,
                'status' => ClientStatus::ACTIVE->value,
            ]);

        $response->assertOk();
        $response->assertJsonPath('data.name', 'Updated Client');
    }

    public function test_user_can_delete_their_own_client()
    {
        $user = User::factory()->create();

        $client = Client::factory()->create([
            'name' => 'My Client',
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/clients/{$client->id}");

        $response->assertOk();
        $this->assertSoftDeleted('clients', ['id' => $client->id]);
    }
}
