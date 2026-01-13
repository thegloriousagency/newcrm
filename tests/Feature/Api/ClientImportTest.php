<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Enums\ClientStatus;
use App\Domain\Client\Enums\ClientType;
use App\Domain\Client\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_new_clients()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/clients/import', [
            'clients' => [
                [
                    'name' => 'Acme Corp',
                    'email' => 'contact@acme.com',
                    'type' => ClientType::COMPANY->value,
                    'status' => ClientStatus::ACTIVE->value,
                ],
                [
                    'name' => 'Widget Inc',
                    'email' => 'hello@widget.com',
                    'type' => ClientType::COMPANY->value,
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'counts' => ['created' => 2, 'updated' => 0, 'failed' => 0],
        ]);

        $this->assertDatabaseHas('clients', [
            'name' => 'Acme Corp',
            'email' => 'contact@acme.com',
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseHas('clients', [
            'name' => 'Widget Inc',
            'email' => 'hello@widget.com',
            'created_by' => $user->id,
        ]);
    }

    public function test_import_updates_existing_clients_by_email()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $existingClient = Client::factory()->create([
            'email' => 'existing@example.com',
            'name' => 'Old Name',
            'created_by' => $user->id,
        ]);

        $response = $this->postJson('/api/v1/clients/import', [
            'clients' => [
                [
                    'name' => 'Updated Name',
                    'email' => 'existing@example.com',
                    'type' => ClientType::COMPANY->value,
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'counts' => ['created' => 0, 'updated' => 1, 'failed' => 0],
        ]);

        $this->assertDatabaseHas('clients', [
            'id' => $existingClient->id,
            'email' => 'existing@example.com',
            'name' => 'Updated Name',
        ]);
    }

    public function test_import_reports_validation_failures()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/clients/import', [
            'clients' => [
                ['name' => 'Valid Client', 'email' => 'valid@example.com'],
                ['email' => 'no-name@example.com'], // Missing name
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['clients.1.name']);
    }

    public function test_import_validates_limit()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $clients = collect(range(1, 501))->map(fn($i) => [
            'name' => "Client {$i}",
            'email' => "client{$i}@example.com",
        ])->toArray();

        $response = $this->postJson('/api/v1/clients/import', [
            'clients' => $clients,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['clients']);
    }

    public function test_import_requires_authentication()
    {
        $response = $this->postJson('/api/v1/clients/import', [
            'clients' => [
                ['name' => 'Test Client', 'email' => 'test@example.com'],
            ],
        ]);

        $response->assertUnauthorized();
    }

    public function test_import_enforces_rate_limiting()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Make 11 requests in quick succession
        for ($i = 0; $i < 11; $i++) {
            $response = $this->postJson('/api/v1/clients/import', [
                'clients' => [['name' => "Client {$i}", 'email' => "client{$i}@example.com"]],
            ]);

            if ($i < 10) {
                $response->assertOk();
            } else {
                $response->assertStatus(429); // Too Many Requests
            }
        }
    }
}
