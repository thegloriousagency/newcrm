<?php

namespace Tests\Feature\Livewire;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Livewire\Invoices\InvoicesList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InvoicesListTest extends TestCase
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

    public function test_invoices_list_page_is_displayed(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('invoices.index'));

        $response->assertOk();
        $response->assertSeeLivewire(InvoicesList::class);
    }

    public function test_create_invoice_button_is_visible_for_authorized_user(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->assertSee('Create Invoice');
    }

    public function test_empty_state_shows_create_invoice_cta(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->assertSee('No invoices found')
            ->assertSee('Create Invoice');
    }

    public function test_invoices_list_requires_authentication(): void
    {
        $response = $this->get(route('invoices.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_can_see_invoices_in_list(): void
    {
        $invoice = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->assertSee($invoice->number);
    }

    public function test_can_filter_by_status(): void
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
            ->test(InvoicesList::class)
            ->set('statusFilter', 'draft')
            ->assertSee($draftInvoice->number)
            ->assertDontSee($issuedInvoice->number);
    }

    public function test_can_filter_by_client(): void
    {
        $client2 = Client::factory()->create();
        $project2 = Project::factory()->create([
            'client_id' => $client2->id,
            'project_manager_id' => $this->user->id,
        ]);

        $invoice1 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $invoice2 = Invoice::factory()->create([
            'project_id' => $project2->id,
            'client_id' => $client2->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('clientFilter', $this->client->id)
            ->assertSee($invoice1->number)
            ->assertDontSee($invoice2->number);
    }

    public function test_can_filter_by_project(): void
    {
        $project2 = Project::factory()->create([
            'client_id' => $this->client->id,
            'project_manager_id' => $this->user->id,
        ]);

        $invoice1 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $invoice2 = Invoice::factory()->create([
            'project_id' => $project2->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('projectFilter', $this->project->id)
            ->assertSee($invoice1->number)
            ->assertDontSee($invoice2->number);
    }

    public function test_can_filter_by_billing_profile(): void
    {
        $billingProfile2 = BillingProfile::factory()->create();

        $invoice1 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $invoice2 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $billingProfile2->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('billingProfileFilter', $this->billingProfile->id)
            ->assertSee($invoice1->number)
            ->assertDontSee($invoice2->number);
    }

    public function test_can_search_by_invoice_number(): void
    {
        $invoice1 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'number' => 'INV-001',
        ]);

        $invoice2 = Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'number' => 'INV-002',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('search', '001')
            ->assertSee('INV-001')
            ->assertDontSee('INV-002');
    }

    public function test_can_search_by_client_name(): void
    {
        $client1 = Client::factory()->create(['name' => 'Acme Corporation']);
        $client2 = Client::factory()->create(['name' => 'Widget Inc']);

        $project1 = Project::factory()->create([
            'client_id' => $client1->id,
            'project_manager_id' => $this->user->id,
        ]);
        $project2 = Project::factory()->create([
            'client_id' => $client2->id,
            'project_manager_id' => $this->user->id,
        ]);

        $invoice1 = Invoice::factory()->create([
            'project_id' => $project1->id,
            'client_id' => $client1->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        $invoice2 = Invoice::factory()->create([
            'project_id' => $project2->id,
            'client_id' => $client2->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('search', 'Acme')
            ->assertSee($invoice1->number)
            ->assertDontSee($invoice2->number);
    }

    public function test_can_switch_tabs(): void
    {
        $outstandingInvoice = Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'balance_due' => 100,
        ]);

        $paidInvoice = Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'balance_due' => 0,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('tab', 'outstanding')
            ->assertSee($outstandingInvoice->number)
            ->assertDontSee($paidInvoice->number);
    }

    public function test_can_sort_by_field(): void
    {
        Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'number' => 'INV-001',
            'created_at' => now()->subDays(2),
        ]);

        Invoice::factory()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'number' => 'INV-002',
            'created_at' => now()->subDay(),
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->call('sortBy', 'created_at');

        $component->assertSet('sortField', 'created_at');
        $component->assertSet('sortDirection', 'asc');
    }

    public function test_can_reset_filters(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('search', 'test')
            ->set('statusFilter', 'issued')
            ->set('clientFilter', $this->client->id)
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('statusFilter', 'all')
            ->assertSet('clientFilter', null);
    }

    public function test_summary_shows_correct_counts(): void
    {
        Invoice::factory()->issued()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 1000,
            'balance_due' => 1000,
        ]);

        Invoice::factory()->paid()->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
            'total' => 500,
            'balance_due' => 0,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(InvoicesList::class);

        $summary = $component->viewData('summary');

        $this->assertEquals(1, $summary['count_issued']);
        $this->assertEquals(1, $summary['count_paid']);
        $this->assertEquals(1, $summary['count_outstanding']);
    }

    public function test_pagination_resets_on_filter_change(): void
    {
        Invoice::factory()->count(25)->create([
            'project_id' => $this->project->id,
            'client_id' => $this->client->id,
            'billing_profile_id' => $this->billingProfile->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoicesList::class)
            ->set('page', 2)
            ->set('statusFilter', 'draft')
            ->assertSet('page', 1);
    }
}
