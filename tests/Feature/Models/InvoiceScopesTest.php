<?php

namespace Tests\Feature\Models;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceScopesTest extends TestCase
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

    public function test_draft_scope_returns_only_draft_invoices(): void
    {
        Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $drafts = Invoice::draft()->get();

        $this->assertCount(1, $drafts);
        $this->assertEquals('draft', $drafts->first()->status->value);
    }

    public function test_issued_scope_returns_only_issued_invoices(): void
    {
        Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $issued = Invoice::issued()->get();

        $this->assertCount(1, $issued);
        $this->assertEquals('issued', $issued->first()->status->value);
    }

    public function test_paid_scope_returns_only_paid_invoices(): void
    {
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $paid = Invoice::paid()->get();

        $this->assertCount(1, $paid);
        $this->assertEquals('paid', $paid->first()->status->value);
    }

    public function test_void_scope_returns_only_void_invoices(): void
    {
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Invoice::factory()->void()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $void = Invoice::void()->get();

        $this->assertCount(1, $void);
        $this->assertEquals('void', $void->first()->status->value);
    }

    public function test_outstanding_scope_returns_issued_with_balance_due(): void
    {
        // Draft - should not be included
        Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        // Issued with balance - should be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 500,
        ]);

        // Issued with zero balance - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 0,
        ]);

        // Paid - should not be included
        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 0,
        ]);

        // Void - should not be included
        Invoice::factory()->void()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 0,
        ]);

        $outstanding = Invoice::outstanding()->get();

        $this->assertCount(1, $outstanding);
        $this->assertEquals('issued', $outstanding->first()->status->value);
        $this->assertGreaterThan(0, $outstanding->first()->balance_due);
    }

    public function test_overdue_scope_returns_issued_with_balance_and_past_due_date(): void
    {
        // Issued with balance but no due date - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'due_date' => null,
        ]);

        // Issued with balance and future due date - should not be included
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
            'due_date' => now()->addDays(5),
        ]);

        // Issued with balance and past due date - should be included
        Invoice::factory()->issued()->create([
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
            'total' => 1000,
            'balance_due' => 0,
            'due_date' => now()->subDays(5),
        ]);

        // Paid with past due date - should not be included
        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 0,
            'due_date' => now()->subDays(5),
        ]);

        $overdue = Invoice::overdue()->get();

        $this->assertCount(1, $overdue);
        $this->assertEquals('issued', $overdue->first()->status->value);
        $this->assertGreaterThan(0, $overdue->first()->balance_due);
        $this->assertTrue($overdue->first()->due_date->isPast());
    }

    public function test_scopes_can_be_chained_with_other_conditions(): void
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

        $outstanding = Invoice::outstanding()
            ->where('billing_profile_id', $profile1->id)
            ->get();

        $this->assertCount(1, $outstanding);
        $this->assertEquals($profile1->id, $outstanding->first()->billing_profile_id);
    }
}
