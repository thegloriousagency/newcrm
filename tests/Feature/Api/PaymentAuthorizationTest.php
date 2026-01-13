<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_payments_for_inaccessible_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/projects/{$projectB->id}/payments");

        $response->assertForbidden();
    }

    public function test_user_cannot_create_payment_for_inaccessible_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->postJson("/api/v1/projects/{$projectB->id}/payments", [
                'amount' => 1000.00,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'bank_transfer',
            ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_view_payment_from_inaccessible_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $payment = Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 1000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/payments/{$payment->id}");

        $response->assertForbidden();
    }

    public function test_user_cannot_update_payment_from_inaccessible_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $payment = Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 1000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->putJson("/api/v1/payments/{$payment->id}", [
                'amount' => 2000.00,
                'payment_date' => now()->toDateString(),
            ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_delete_payment_from_inaccessible_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $payment = Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 1000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->deleteJson("/api/v1/payments/{$payment->id}");

        $response->assertForbidden();
    }

    public function test_user_can_manage_payments_for_accessible_project()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['created_by' => $user->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $project = Project::factory()->create([
            'client_id' => $client->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $user->id,
            'project_manager_id' => $user->id,
        ]);

        // Create payment
        $createResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/payments", [
                'amount' => 1000.00,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'bank_transfer',
            ]);

        $createResponse->assertCreated();
        $paymentId = $createResponse->json('data.id');

        // View payment
        $viewResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/payments/{$paymentId}");

        $viewResponse->assertOk();

        // Update payment
        $updateResponse = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/payments/{$paymentId}", [
                'amount' => 1500.00,
                'payment_date' => now()->toDateString(),
            ]);

        $updateResponse->assertOk();

        // Delete payment
        $deleteResponse = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/payments/{$paymentId}");

        $deleteResponse->assertOk();
    }
}
