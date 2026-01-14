<?php

namespace Tests\Feature\Activity;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceActivityPayloadTest extends TestCase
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

    public function test_invoice_created_activity_has_required_properties(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'created')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;
        $this->assertIsArray($props);

        // Required base properties
        $this->assertArrayHasKey('invoice_id', $props);
        $this->assertArrayHasKey('project_id', $props);
        $this->assertArrayHasKey('client_id', $props);
        $this->assertArrayHasKey('billing_profile_id', $props);
        $this->assertArrayHasKey('number', $props);
        $this->assertArrayHasKey('currency', $props);
        $this->assertArrayHasKey('subtotal', $props);
        $this->assertArrayHasKey('tax_total', $props);
        $this->assertArrayHasKey('total', $props);
        $this->assertArrayHasKey('balance_due', $props);
        $this->assertArrayHasKey('status', $props);
        $this->assertArrayHasKey('action', $props);

        // Verify status is string
        $this->assertIsString($props['status']);
        $this->assertEquals('draft', $props['status']);

        // Verify action
        $this->assertEquals('created', $props['action']);
    }

    public function test_invoice_issued_activity_has_transition_properties(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'issue']);

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'issued')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;

        // Base properties
        $this->assertArrayHasKey('invoice_id', $props);
        $this->assertArrayHasKey('project_id', $props);
        $this->assertArrayHasKey('status', $props);

        // Transition-specific properties
        $this->assertArrayHasKey('previous_status', $props);
        $this->assertArrayHasKey('new_status', $props);
        $this->assertArrayHasKey('action', $props);

        // Verify values
        $this->assertEquals('draft', $props['previous_status']);
        $this->assertEquals('issued', $props['new_status']);
        $this->assertEquals('issued', $props['action']);
        $this->assertIsString($props['status']);
    }

    public function test_invoice_voided_activity_has_transition_properties(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'void']);

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'voided')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;

        // Transition properties
        $this->assertArrayHasKey('previous_status', $props);
        $this->assertArrayHasKey('new_status', $props);
        $this->assertArrayHasKey('action', $props);

        $this->assertEquals('issued', $props['previous_status']);
        $this->assertEquals('void', $props['new_status']);
        $this->assertEquals('voided', $props['action']);

        // Verify balance_due is zero as string
        $this->assertEquals('0.00', $props['balance_due']);
    }

    public function test_invoice_paid_activity_has_transition_properties(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'mark_paid']);

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'paid')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;

        // Transition properties
        $this->assertArrayHasKey('previous_status', $props);
        $this->assertArrayHasKey('new_status', $props);
        $this->assertArrayHasKey('action', $props);

        $this->assertEquals('issued', $props['previous_status']);
        $this->assertEquals('paid', $props['new_status']);
        $this->assertEquals('paid', $props['action']);

        // Verify balance_due is zero
        $this->assertEquals('0.00', $props['balance_due']);
    }

    public function test_invoice_item_added_activity_has_item_properties(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        $item = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'description' => 'Test item',
            'quantity' => 5,
            'unit_price' => 100,
            'tax_rate' => 13,
        ]);

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'item_added')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;

        // Base invoice properties
        $this->assertArrayHasKey('invoice_id', $props);
        $this->assertArrayHasKey('project_id', $props);
        $this->assertArrayHasKey('status', $props);

        // Item-specific properties
        $this->assertArrayHasKey('invoice_item_id', $props);
        $this->assertArrayHasKey('item_description', $props);
        $this->assertArrayHasKey('item_quantity', $props);
        $this->assertArrayHasKey('item_unit_price', $props);
        $this->assertArrayHasKey('item_tax_rate', $props);
        $this->assertArrayHasKey('item_line_subtotal', $props);
        $this->assertArrayHasKey('item_line_tax', $props);
        $this->assertArrayHasKey('item_line_total', $props);
        $this->assertArrayHasKey('action', $props);

        // Verify values
        $this->assertEquals($item->id, $props['invoice_item_id']);
        $this->assertEquals('Test item', $props['item_description']);
        $this->assertEquals('item_added', $props['action']);

        // Verify numeric values are strings
        $this->assertIsString($props['item_quantity']);
        $this->assertIsString($props['item_unit_price']);
    }

    public function test_invoice_item_deleted_activity_has_item_properties(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        $item = InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/invoice-items/{$item->id}");

        $activity = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('type', 'item_deleted')
            ->first();

        $this->assertNotNull($activity);

        $props = $activity->properties;

        // Verify item properties exist
        $this->assertArrayHasKey('invoice_item_id', $props);
        $this->assertArrayHasKey('item_description', $props);
        $this->assertArrayHasKey('action', $props);

        $this->assertEquals('item_deleted', $props['action']);
    }

    public function test_all_invoice_activities_have_consistent_base_structure(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'client_id' => $this->project->client_id,
        ]);

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        // Trigger multiple activities
        $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}/status", ['action' => 'issue']);

        $activities = Activity::where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->get();

        $this->assertGreaterThan(0, $activities->count());

        $requiredKeys = [
            'invoice_id',
            'project_id',
            'client_id',
            'billing_profile_id',
            'status',
        ];

        foreach ($activities as $activity) {
            foreach ($requiredKeys as $key) {
                $this->assertArrayHasKey($key, $activity->properties,
                    "Activity type '{$activity->type}' missing required key '{$key}'");
            }

            // Verify status is always a string
            $this->assertIsString($activity->properties['status'],
                "Activity type '{$activity->type}' has non-string status");
        }
    }
}
