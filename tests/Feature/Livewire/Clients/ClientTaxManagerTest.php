<?php

namespace Tests\Feature\Livewire\Clients;

use App\Domain\Billing\Models\ClientTax;
use App\Domain\Client\Models\Client;
use App\Livewire\Clients\ClientTaxManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientTaxManagerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->client = Client::factory()->create();
    }

    public function test_client_tax_manager_page_is_displayed(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('clients.show', $this->client));

        $response->assertOk();
        $response->assertSeeLivewire(ClientTaxManager::class);
    }

    public function test_can_view_tax_rates(): void
    {
        $tax = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->assertSee('GST')
            ->assertSee('5.000');
    }

    public function test_can_create_tax_rate(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('showCreateForm')
            ->assertSet('showForm', true)
            ->set('form.tax_type', 'VAT')
            ->set('form.rate', 20.0)
            ->set('form.description', 'Value Added Tax')
            ->set('form.is_default', true)
            ->call('saveTax')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('client_taxes', [
            'client_id' => $this->client->id,
            'tax_type' => 'VAT',
            'rate' => 20.0,
            'description' => 'Value Added Tax',
            'is_default' => true,
        ]);
    }

    public function test_can_edit_tax_rate(): void
    {
        $tax = ClientTax::factory()->create([
            'client_id' => $this->client->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('editTax', $tax->id)
            ->assertSet('editingTaxId', $tax->id)
            ->set('form.tax_type', 'Updated Tax')
            ->set('form.rate', 15.0)
            ->call('saveTax')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('client_taxes', [
            'id' => $tax->id,
            'tax_type' => 'Updated Tax',
            'rate' => 15.0,
        ]);
    }

    public function test_can_toggle_tax_active_status(): void
    {
        $tax = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('toggleActive', $tax->id);

        $this->assertDatabaseHas('client_taxes', [
            'id' => $tax->id,
            'is_active' => false,
        ]);
    }

    public function test_can_set_tax_as_default(): void
    {
        $tax1 = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'is_default' => true,
        ]);

        $tax2 = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'is_default' => false,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('setAsDefault', $tax2->id);

        $this->assertDatabaseHas('client_taxes', [
            'id' => $tax1->id,
            'is_default' => false,
        ]);

        $this->assertDatabaseHas('client_taxes', [
            'id' => $tax2->id,
            'is_default' => true,
        ]);
    }

    public function test_can_delete_tax_rate(): void
    {
        $tax = ClientTax::factory()->create([
            'client_id' => $this->client->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('deleteTax', $tax->id);

        $this->assertDatabaseMissing('client_taxes', [
            'id' => $tax->id,
        ]);
    }

    public function test_can_search_tax_rates(): void
    {
        $tax1 = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'GST',
        ]);

        $tax2 = ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'VAT',
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->set('search', 'GST')
            ->assertSee('GST')
            ->assertDontSee('VAT');
    }

    public function test_validates_required_fields(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('showCreateForm')
            ->set('form.tax_type', '')
            ->set('form.rate', '')
            ->call('saveTax')
            ->assertHasErrors(['form.tax_type', 'form.rate']);
    }

    public function test_validates_rate_range(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('showCreateForm')
            ->set('form.tax_type', 'Test Tax')
            ->set('form.rate', 150.0)
            ->call('saveTax')
            ->assertHasErrors(['form.rate']);
    }

    public function test_validates_unique_tax_type(): void
    {
        ClientTax::factory()->create([
            'client_id' => $this->client->id,
            'tax_type' => 'GST',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('showCreateForm')
            ->set('form.tax_type', 'GST')
            ->set('form.rate', 5.0)
            ->call('saveTax')
            ->assertHasErrors(['form.rate']);
    }

    public function test_can_cancel_form(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientTaxManager::class, ['client' => $this->client])
            ->call('showCreateForm')
            ->assertSet('showForm', true)
            ->call('cancel')
            ->assertSet('showForm', false);
    }
}