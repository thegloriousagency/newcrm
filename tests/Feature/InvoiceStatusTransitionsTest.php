<?php

namespace Tests\Feature;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceStatusTransitionsTest extends TestCase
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

    public function test_issue_assigns_number_and_sets_status_to_issued(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        // Add at least one item
        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'quantity' => 10,
            'unit_price' => 100,
            'tax_rate' => 13,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'issue',
            ]);

        $response->assertStatus(200);

        $invoice->refresh();

        $this->assertEquals('issued', $invoice->status->value);
        $this->assertNotNull($invoice->number);
        $this->assertNotNull($invoice->issue_date);
        $this->assertEquals($invoice->total, $invoice->balance_due);
    }

    public function test_cannot_issue_invoice_without_items(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'issue',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_cannot_update_invoice_after_issued(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        // Issue the invoice
        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'issue',
            ]);

        // Try to update
        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}", [
                'notes' => 'Trying to update',
            ]);

        $response->assertStatus(403);
    }

    public function test_void_sets_balance_due_to_zero_and_status_to_void(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'void',
            ]);

        $response->assertStatus(200);

        $invoice->refresh();

        $this->assertEquals('void', $invoice->status->value);
        $this->assertEquals('0.00', $invoice->balance_due);
    }

    public function test_mark_paid_sets_balance_due_to_zero_and_status_to_paid(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'mark_paid',
            ]);

        $response->assertStatus(200);

        $invoice->refresh();

        $this->assertEquals('paid', $invoice->status->value);
        $this->assertEquals('0.00', $invoice->balance_due);
    }

    public function test_numbering_increments_per_billing_profile(): void
    {
        // Create two draft invoices with items
        $invoice1 = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);
        InvoiceItem::factory()->create(['invoice_id' => $invoice1->id]);

        $invoice2 = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);
        InvoiceItem::factory()->create(['invoice_id' => $invoice2->id]);

        // Issue both
        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice1->id}/status", ['action' => 'issue']);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice2->id}/status", ['action' => 'issue']);

        $invoice1->refresh();
        $invoice2->refresh();

        $this->assertNotNull($invoice1->number);
        $this->assertNotNull($invoice2->number);
        $this->assertNotEquals($invoice1->number, $invoice2->number);

        // Extract numbers and verify sequence
        preg_match('/-(\d+)$/', $invoice1->number, $matches1);
        preg_match('/-(\d+)$/', $invoice2->number, $matches2);

        $num1 = (int) $matches1[1];
        $num2 = (int) $matches2[1];

        $this->assertEquals($num1 + 1, $num2);
    }

    public function test_numbering_isolation_per_billing_profile(): void
    {
        $profileA = $this->billingProfile;
        $profileB = BillingProfile::factory()->create();

        // Create invoice for profile A
        $invoiceA = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $profileA->id,
        ]);
        InvoiceItem::factory()->create(['invoice_id' => $invoiceA->id]);

        // Create invoice for profile B
        $invoiceB = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $profileB->id,
        ]);
        InvoiceItem::factory()->create(['invoice_id' => $invoiceB->id]);

        // Issue both
        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoiceA->id}/status", ['action' => 'issue']);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoiceB->id}/status", ['action' => 'issue']);

        $invoiceA->refresh();
        $invoiceB->refresh();

        // Both should have number ending in 00001 (first invoice for each profile)
        $this->assertStringEndsWith('00001', $invoiceA->number);
        $this->assertStringEndsWith('00001', $invoiceB->number);
    }

    public function test_concurrency_safety_multiple_invoices_get_unique_numbers(): void
    {
        $invoices = [];

        // Create 5 draft invoices with items
        for ($i = 0; $i < 5; $i++) {
            $invoice = Invoice::factory()->draft()->create([
                'project_id' => $this->project->id,
                'billing_profile_id' => $this->billingProfile->id,
            ]);
            InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);
            $invoices[] = $invoice;
        }

        // Issue all invoices
        foreach ($invoices as $invoice) {
            $this->actingAs($this->user, 'sanctum')
                ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'issue']);
        }

        // Collect all numbers
        $numbers = [];
        foreach ($invoices as $invoice) {
            $invoice->refresh();
            $numbers[] = $invoice->number;
        }

        // Verify all numbers are unique
        $uniqueNumbers = array_unique($numbers);
        $this->assertCount(5, $uniqueNumbers);
        $this->assertCount(5, $numbers);
    }

    public function test_cannot_issue_already_issued_invoice(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'issue',
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_void_already_voided_invoice(): void
    {
        $invoice = Invoice::factory()->void()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'void',
            ]);

        $response->assertStatus(422);
    }

    public function test_cannot_mark_paid_draft_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", [
                'action' => 'mark_paid',
            ]);

        $response->assertStatus(422);
    }

    public function test_activity_is_logged_when_invoice_is_issued(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'issue']);

        $this->assertDatabaseHas('activities', [
            'type' => 'issued',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_activity_is_logged_when_invoice_is_voided(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'void']);

        $this->assertDatabaseHas('activities', [
            'type' => 'voided',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_activity_is_logged_when_invoice_is_marked_paid(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'mark_paid']);

        $this->assertDatabaseHas('activities', [
            'type' => 'paid',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
        ]);
    }
}
