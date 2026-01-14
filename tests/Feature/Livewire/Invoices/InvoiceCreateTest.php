<?php

namespace Tests\Feature\Livewire\Invoices;

use App\Domain\Billing\Models\BillingProfile;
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
        $this->assertEquals('draft', $invoice->status);
        $this->assertEquals($this->project->id, $invoice->project_id);
        $this->assertEquals($this->client->id, $invoice->client_id);
        $this->assertEquals($billingProfile->id, $invoice->billing_profile_id);
    }
}
