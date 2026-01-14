<?php

namespace Tests\Feature\Livewire;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Livewire\Invoices\InvoiceShow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceShowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Client $client;
    protected Project $project;
    protected BillingProfile $billingProfile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $this->client->id,
            'project_manager_id' => $this->user->id,
        ]);
        $this->billingProfile = BillingProfile::factory()->create();
    }

    public function test_invoice_show_page_is_displayed(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $this->actingAs($this->user);

        $response = $this->get(route('invoices.show', $invoice));

        $response->assertOk();
        $response->assertSeeLivewire(InvoiceShow::class);
    }

    public function test_invoice_show_requires_authentication(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->get(route('invoices.show', $invoice));

        $response->assertRedirect(route('login'));
    }

    public function test_can_view_invoice_details(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'number' => 'INV-12345',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->assertSee('INV-12345')
            ->assertSee($this->billingProfile->name)
            ->assertSee($this->client->name)
            ->assertSee($this->project->name);
    }

    public function test_can_view_invoice_items(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'description' => 'Test Item',
            'quantity' => 10,
            'unit_price' => 100,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('tab', 'items')
            ->assertSee('Test Item')
            ->assertSee('10')
            ->assertSee('100');
    }

    public function test_can_switch_tabs(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('tab', 'items')
            ->assertSet('tab', 'items')
            ->set('tab', 'activity')
            ->assertSet('tab', 'activity');
    }

    public function test_can_issue_draft_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
        ]);

        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmIssue')
            ->assertSet('confirmingIssue', true)
            ->call('issue')
            ->assertSet('confirmingIssue', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'issued',
        ]);
    }

    public function test_cannot_issue_invoice_without_items(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmIssue')
            ->call('issue');

        $component->assertSet('errorMessage', 'Invoice must have at least one line item to be issued.');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'draft',
        ]);
    }

    public function test_can_void_draft_invoice(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmVoid')
            ->assertSet('confirmingVoid', true)
            ->call('void')
            ->assertSet('confirmingVoid', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'void',
        ]);
    }

    public function test_can_void_issued_invoice(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmVoid')
            ->call('void')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'void',
        ]);
    }

    public function test_can_mark_issued_invoice_as_paid(): void
    {
        $invoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'balance_due' => 1000,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmMarkPaid')
            ->assertSet('confirmingMarkPaid', true)
            ->call('markPaid')
            ->assertSet('confirmingMarkPaid', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
            'balance_due' => 0,
        ]);
    }

    public function test_cannot_mark_draft_invoice_as_paid(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('confirmMarkPaid')
            ->call('markPaid');

        $component->assertSet('errorMessage', 'Invoice must be issued to be marked as paid.');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'draft',
        ]);
    }

    public function test_issue_button_only_shown_for_draft_invoices(): void
    {
        $draftInvoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $issuedInvoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $draftInvoice])
            ->assertSee('Issue Invoice');

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $issuedInvoice])
            ->assertDontSee('Issue Invoice');
    }

    public function test_mark_paid_button_only_shown_for_issued_invoices(): void
    {
        $draftInvoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $issuedInvoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $draftInvoice])
            ->assertDontSee('Mark as Paid');

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $issuedInvoice])
            ->assertSee('Mark as Paid');
    }

    public function test_void_button_not_shown_for_paid_invoices(): void
    {
        $paidInvoice = Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $paidInvoice])
            ->assertDontSee('Void Invoice');
    }

    public function test_void_button_not_shown_for_void_invoices(): void
    {
        $voidInvoice = Invoice::factory()->void()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $voidInvoice])
            ->assertDontSee('Void Invoice');
    }

    public function test_draft_invoice_shows_add_item_form(): void
    {
        $draftInvoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $draftInvoice])
            ->set('tab', 'items')
            ->assertSee('Add line item');
    }

    public function test_issued_invoice_hides_add_item_form(): void
    {
        $issuedInvoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $issuedInvoice])
            ->set('tab', 'items')
            ->assertDontSee('Add line item');
    }

    public function test_can_add_item_to_draft_invoice(): void
    {
        $draftInvoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $draftInvoice])
            ->set('tab', 'items')
            ->set('itemDescription', 'Design work')
            ->set('itemQuantity', 2)
            ->set('itemUnitPrice', 100)
            ->set('itemTaxRate', 10)
            ->call('addItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $draftInvoice->id,
            'description' => 'Design work',
        ]);

        $this->assertEquals(220.0, (float) $draftInvoice->fresh()->total);
    }

    public function test_displays_activity_timeline(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('tab', 'activity')
            ->assertSee('Created');
    }

    public function test_status_badge_color_changes_by_status(): void
    {
        $invoice = Invoice::factory()->draft()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice]);

        $badgeColor = $component->instance()->statusBadgeColor('draft');
        $this->assertEquals('gray', $badgeColor);

        $badgeColor = $component->instance()->statusBadgeColor('issued');
        $this->assertEquals('blue', $badgeColor);

        $badgeColor = $component->instance()->statusBadgeColor('paid');
        $this->assertEquals('green', $badgeColor);

        $badgeColor = $component->instance()->statusBadgeColor('void');
        $this->assertEquals('red', $badgeColor);
    }

    public function test_activity_type_labels_are_human_readable(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice]);

        $this->assertEquals('Created', $component->instance()->activityTypeLabel('created'));
        $this->assertEquals('Issued', $component->instance()->activityTypeLabel('issued'));
        $this->assertEquals('Voided', $component->instance()->activityTypeLabel('voided'));
        $this->assertEquals('Marked as Paid', $component->instance()->activityTypeLabel('paid'));
    }

    public function test_shows_financial_summary(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'subtotal' => 1000,
            'tax_total' => 130,
            'total' => 1130,
            'balance_due' => 1130,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->assertSee('1000')
            ->assertSee('130')
            ->assertSee('1130');
    }

    public function test_shows_links_to_client_and_project(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('invoices.show', $invoice));

        $response->assertSee(route('clients.show', $this->client->id));
        $response->assertSee(route('projects.show', $this->project->id));
    }
}
