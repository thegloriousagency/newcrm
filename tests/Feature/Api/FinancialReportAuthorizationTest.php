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

class FinancialReportAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_report_only_includes_accessible_project_payments()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectA = Project::factory()->create([
            'client_id' => $clientA->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userA->id,
            'project_manager_id' => $userA->id,
        ]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $paymentA = Payment::factory()->create([
            'project_id' => $projectA->id,
            'amount' => 1000.00,
            'payment_date' => now(),
            'created_by' => $userA->id,
        ]);

        $paymentB = Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 2000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/reports/financials/monthly?year=' . now()->year . '&month=' . now()->month);

        $response->assertOk();
        $this->assertEquals(1000.00, $response->json('total_earned'));
        $this->assertEquals(1, $response->json('payment_count'));
    }

    public function test_outstanding_report_only_includes_accessible_projects()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectA = Project::factory()->create([
            'client_id' => $clientA->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'budget' => 10000.00,
            'created_by' => $userA->id,
            'project_manager_id' => $userA->id,
        ]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'budget' => 20000.00,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        Payment::factory()->create([
            'project_id' => $projectA->id,
            'amount' => 5000.00,
            'payment_date' => now(),
            'created_by' => $userA->id,
        ]);

        Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 10000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/reports/financials/outstanding');

        $response->assertOk();
        $this->assertEquals(5000.00, $response->json('total_outstanding'));
        $this->assertCount(1, $response->json('projects'));
    }

    public function test_summary_report_only_includes_accessible_projects()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectA = Project::factory()->create([
            'client_id' => $clientA->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'budget' => 10000.00,
            'created_by' => $userA->id,
            'project_manager_id' => $userA->id,
        ]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'budget' => 20000.00,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        Payment::factory()->create([
            'project_id' => $projectA->id,
            'amount' => 5000.00,
            'payment_date' => now(),
            'created_by' => $userA->id,
        ]);

        Payment::factory()->create([
            'project_id' => $projectB->id,
            'amount' => 15000.00,
            'payment_date' => now(),
            'created_by' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/reports/financials/summary');

        $response->assertOk();
        $this->assertEquals(5000.00, $response->json('total_revenue'));
        $this->assertEquals(5000.00, $response->json('total_outstanding'));
        $this->assertEquals(10000.00, $response->json('total_contract_value'));
    }
}
