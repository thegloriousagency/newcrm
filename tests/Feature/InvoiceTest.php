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

class InvoiceTest extends TestCase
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

    public function test_can_create_invoice_for_project(): void
    {
        $data = [
            'billing_profile_id' => $this->billingProfile->id,
            'notes' => 'Test invoice',
        ];

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/projects/{$this->project->id}/invoices", $data);

        $response->assertStatus(201)
            ->assertJsonFragment(['notes' => 'Test invoice']);

        $this->assertDatabaseHas('invoices', [
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
            'status' => 'draft',
        ]);
    }

    public function test_can_list_invoices_for_project(): void
    {
        Invoice::factory()->count(3)->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/projects/{$this->project->id}/invoices");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_view_invoice(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/invoices/{$invoice->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $invoice->id]);
    }

    public function test_can_update_draft_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoices/{$invoice->id}", [
                'notes' => 'Updated notes',
            ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['notes' => 'Updated notes']);
    }

    public function test_can_delete_draft_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/invoices/{$invoice->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('invoices', [
            'id' => $invoice->id,
        ]);
    }

    public function test_can_add_items_to_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $data = [
            'description' => 'Development work',
            'quantity' => 10,
            'unit_price' => 100,
            'tax_rate' => 13,
        ];

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/invoices/{$invoice->id}/items", $data);

        $response->assertStatus(201)
            ->assertJsonFragment(['description' => 'Development work']);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Development work',
        ]);
    }

    public function test_invoice_totals_recalculate_when_items_added(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        // Add an item
        $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/invoices/{$invoice->id}/items", [
                'description' => 'Item 1',
                'quantity' => 10,
                'unit_price' => 100,
                'tax_rate' => 13,
            ]);

        // Refresh invoice
        $invoice->refresh();

        $this->assertEquals('1000.00', $invoice->subtotal);
        $this->assertEquals('130.00', $invoice->tax_total);
        $this->assertEquals('1130.00', $invoice->total);
    }

    public function test_can_update_invoice_item(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $item = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/invoice-items/{$item->id}", [
                'description' => 'Updated description',
            ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['description' => 'Updated description']);
    }

    public function test_can_delete_invoice_item(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $item = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/invoice-items/{$item->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('invoice_items', [
            'id' => $item->id,
        ]);
    }

    public function test_validates_required_fields_for_invoice(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/projects/{$this->project->id}/invoices", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['billing_profile_id']);
    }

    public function test_validates_required_fields_for_invoice_item(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/invoices/{$invoice->id}/items", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['description', 'quantity', 'unit_price']);
    }

    public function test_activity_is_logged_on_invoice_creation(): void
    {
        $data = [
            'billing_profile_id' => $this->billingProfile->id,
        ];

        $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/projects/{$this->project->id}/invoices", $data);

        $this->assertDatabaseHas('activities', [
            'type' => 'created',
            'subject_type' => Invoice::class,
        ]);
    }
}
