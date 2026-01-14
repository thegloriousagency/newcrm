<?php

namespace Tests\Feature\Livewire\Invoices;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\ClientTax;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Livewire\Invoices\InvoiceCreate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceCreateTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Client $client;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $this->client->id,
            'project_manager_id' => $this->user->id,
        ]);
    }

    public function test_guest_is_redirected_from_create_page(): void
    {
        $response = $this->get(route('invoices.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_render_create_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('invoices.create'));

        $response->assertOk();
        $response->assertSeeLivewire(InvoiceCreate::class);
    }

    public function test_validation_errors_when_missing_project_or_billing_profile(): void
    {
        BillingProfile::factory()->create(['is_default' => false]);

        Livewire::actingAs($this->user)
            ->test(InvoiceCreate::class)
            ->call('save')
            ->assertHasErrors(['project_id' => 'required', 'billing_profile_id' => 'required']);
    }

    public function test_can_create_invoice_and_redirect_to_show(): void
    {
        $billingProfile = BillingProfile::factory()->create();

        Livewire::actingAs($this->user)
            ->test(InvoiceCreate::class)
            ->set('project_id', $this->project->id)
            ->set('billing_profile_id', $billingProfile->id)
            ->call('save')
            ->assertRedirect();

        $invoice = Invoice::first();

        $this->assertNotNull($invoice);
        $this->assertEquals('draft', $invoice->status->value);
        $this->assertEquals($this->project->id, $invoice->project_id);
        $this->assertEquals($this->client->id, $invoice->client_id);
        $this->assertEquals($billingProfile->id, $invoice->billing_profile_id);
    }

    public function test_invoice_creation_pulls_client_tax_rate(): void
    {
        $billingProfile = BillingProfile::factory()->create();

        // Create a client tax rate (not marked as default)
        ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_default' => false,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceCreate::class)
            ->set('project_id', $this->project->id)
            ->set('billing_profile_id', $billingProfile->id)
            ->call('save')
            ->assertRedirect();

        $invoice = Invoice::first();

        $this->assertNotNull($invoice);
        $this->assertEquals(5.0, $invoice->tax_rate);
    }

    public function test_invoice_creation_with_default_client_tax_rate(): void
    {
        $billingProfile = BillingProfile::factory()->create();

        // Create a default client tax rate
        ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'GST',
            'rate' => 7.5,
            'is_default' => true,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceCreate::class)
            ->set('project_id', $this->project->id)
            ->set('billing_profile_id', $billingProfile->id)
            ->call('save')
            ->assertRedirect();

        $invoice = Invoice::first();

        $this->assertNotNull($invoice);
        $this->assertEquals(7.5, $invoice->tax_rate);
    }

    public function test_invoice_creation_with_no_client_tax_rate(): void
    {
        $billingProfile = BillingProfile::factory()->create();

        // No client tax rate created

        Livewire::actingAs($this->user)
            ->test(InvoiceCreate::class)
            ->set('project_id', $this->project->id)
            ->set('billing_profile_id', $billingProfile->id)
            ->call('save')
            ->assertRedirect();

        $invoice = Invoice::first();

        $this->assertNotNull($invoice);
        $this->assertEquals(0.0, $invoice->tax_rate);
    }
}
