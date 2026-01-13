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

class PaymentPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_index_uses_default_pagination()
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

        // Create 20 payments
        Payment::factory()->count(20)->create([
            'project_id' => $project->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments");

        $response->assertOk();
        $this->assertCount(15, $response->json('data')); // Default is 15
        $response->assertJsonStructure([
            'data',
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ]);
        $this->assertEquals(15, $response->json('meta.per_page'));
    }

    public function test_payment_index_accepts_custom_per_page()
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

        // Create 15 payments
        Payment::factory()->count(15)->create([
            'project_id' => $project->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments?per_page=5");

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(5, $response->json('meta.per_page'));
    }

    public function test_payment_index_clamps_per_page_to_maximum_100()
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

        // Create 150 payments
        Payment::factory()->count(150)->create([
            'project_id' => $project->id,
        ]);

        // Request 200 per page (should be clamped to 100)
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments?per_page=200");

        $response->assertOk();
        $this->assertCount(100, $response->json('data'));
        $this->assertEquals(100, $response->json('meta.per_page'));
    }

    public function test_payment_index_clamps_per_page_to_minimum_1()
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

        Payment::factory()->count(5)->create([
            'project_id' => $project->id,
        ]);

        // Request 0 or negative per page (should be clamped to 1)
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments?per_page=0");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(1, $response->json('meta.per_page'));

        // Test negative value
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments?per_page=-5");

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(1, $response->json('meta.per_page'));
    }

    public function test_payment_index_handles_non_numeric_per_page()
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

        Payment::factory()->count(20)->create([
            'project_id' => $project->id,
        ]);

        // Non-numeric per_page should fall back to default (15)
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments?per_page=invalid");

        $response->assertOk();
        $this->assertCount(15, $response->json('data'));
        $this->assertEquals(15, $response->json('meta.per_page'));
    }

    public function test_payments_are_ordered_by_payment_date_descending()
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

        // Create payments with specific dates
        $payment1 = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_date' => '2026-01-01',
            'amount' => 100,
        ]);
        $payment2 = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_date' => '2026-01-15',
            'amount' => 200,
        ]);
        $payment3 = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_date' => '2026-01-10',
            'amount' => 150,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}/payments");

        $response->assertOk();
        $data = $response->json('data');

        // Should be ordered: payment2 (Jan 15), payment3 (Jan 10), payment1 (Jan 1)
        $this->assertEquals($payment2->id, $data[0]['id']);
        $this->assertEquals($payment3->id, $data[1]['id']);
        $this->assertEquals($payment1->id, $data[2]['id']);
    }
}
