<?php

namespace Tests\Feature\Api\V1\Invoices;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;
    protected BillingProfile $billingProfile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $client->id,
            'project_manager_id' => $this->user->id,
        ]);
        $this->billingProfile = BillingProfile::factory()->create();
    }

    public function test_summary_calculates_totals_correctly(): void
    {
        // Draft invoice - should not be included in total_invoiced
        Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 500,
            'balance_due' => 500,
        ]);

        // Issued invoice with balance - included in total_invoiced and outstanding
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'issue_date' => now()->subDays(10),
            'due_date' => now()->subDays(2), // Overdue
        ]);

        // Issued invoice with zero balance - included in total_invoiced only
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 750,
            'balance_due' => 0,
        ]);

        // Paid invoice - included in total_invoiced and total_paid
        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 2000,
            'balance_due' => 0,
        ]);

        // Void invoice - should not be included in any totals
        Invoice::factory()->void()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 300,
            'balance_due' => 0,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/invoices/summary');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'total_invoiced' => '3750.00', // 1000 + 750 + 2000
                    'total_paid' => '2000.00',
                    'total_outstanding' => '1000.00', // Only the issued with balance
                    'total_overdue' => '1000.00', // The overdue invoice
                    'count_issued' => 2, // Two issued invoices (with and without balance)
                    'count_paid' => 1,
                    'count_outstanding' => 1,
                    'count_overdue' => 1,
                ],
            ]);
    }

    public function test_summary_filters_by_billing_profile(): void
    {
        $profile1 = $this->billingProfile;
        $profile2 = BillingProfile::factory()->create();

        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $profile1->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $profile2->id,
            'total' => 2000,
            'balance_due' => 2000,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/invoices/summary?billing_profile_id={$profile1->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'total_invoiced' => '1000.00',
                    'total_outstanding' => '1000.00',
                    'count_issued' => 1,
                    'count_outstanding' => 1,
                ],
            ]);
    }

    public function test_summary_filters_by_date_range(): void
    {
        // Old invoice
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 500,
            'balance_due' => 500,
            'issue_date' => now()->subDays(30),
        ]);

        // Recent invoice
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'issue_date' => now()->subDays(5),
        ]);

        $dateFrom = now()->subDays(10)->format('Y-m-d');
        $dateTo = now()->format('Y-m-d');

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/invoices/summary?issue_date_from={$dateFrom}&issue_date_to={$dateTo}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'total_invoiced' => '1000.00',
                    'total_outstanding' => '1000.00',
                    'count_issued' => 1,
                    'count_outstanding' => 1,
                ],
            ]);
    }

    public function test_outstanding_returns_correct_invoices(): void
    {
        // Draft - should not be included
        Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 500,
            'balance_due' => 500,
        ]);

        // Issued with balance - should be included
        $outstanding1 = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'issue_date' => now()->subDays(10),
            'due_date' => now()->addDays(5),
        ]);

        // Issued with zero balance - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 750,
            'balance_due' => 0,
        ]);

        // Paid - should not be included
        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 2000,
            'balance_due' => 0,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/invoices/outstanding');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($outstanding1->id, $data[0]['id']);
    }

    public function test_overdue_returns_only_overdue_invoices(): void
    {
        // Issued with balance but no due date - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 500,
            'balance_due' => 500,
            'due_date' => null,
        ]);

        // Issued with balance and future due date - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 750,
            'balance_due' => 750,
            'due_date' => now()->addDays(5),
        ]);

        // Issued with balance and past due date - should be included
        $overdue1 = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'due_date' => now()->subDays(5),
        ]);

        // Issued with past due date but zero balance - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1200,
            'balance_due' => 0,
            'due_date' => now()->subDays(5),
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/invoices/overdue');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($overdue1->id, $data[0]['id']);
    }

    public function test_outstanding_filters_by_project(): void
    {
        $project2 = Project::factory()->create([
            'client_id' => $this->project->client_id,
            'project_manager_id' => $this->user->id,
        ]);

        $invoice1 = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        Invoice::factory()->issued()->create([
            'project_id' => $project2->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 2000,
            'balance_due' => 2000,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/invoices/outstanding?project_id={$this->project->id}");

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($invoice1->id, $data[0]['id']);
    }

    public function test_overdue_orders_by_due_date_ascending(): void
    {
        $invoice1 = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'due_date' => now()->subDays(10),
        ]);

        $invoice2 = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 2000,
            'balance_due' => 2000,
            'due_date' => now()->subDays(5),
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/invoices/overdue');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals($invoice1->id, $data[0]['id']); // Oldest first
        $this->assertEquals($invoice2->id, $data[1]['id']);
    }

    public function test_reports_require_authentication(): void
    {
        $response = $this->getJson('/api/v1/invoices/summary');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/invoices/outstanding');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/invoices/overdue');
        $response->assertStatus(401);
    }
}
