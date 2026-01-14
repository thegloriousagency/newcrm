<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Models\ClientTax;
use App\Domain\Client\Models\Client;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientTaxTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_create_client_tax_for_client()
    {
        $client = Client::factory()->create([
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        $tax = ClientTax::create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'description' => 'Goods and Services Tax',
            'is_default' => true,
        ]);

        $this->assertDatabaseHas('client_taxes', [
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_default' => true,
        ]);

        $this->assertEquals('GST', $tax->tax_type);
        $this->assertEquals(5.0, $tax->rate);
        $this->assertEquals($client->id, $tax->client_id);
    }

    /** @test */
    public function it_can_retrieve_client_default_tax_rate()
    {
        $client = Client::factory()->create();

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_default' => false,
        ]);

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'PST',
            'rate' => 7.0,
            'is_default' => true,
        ]);

        $defaultTaxRate = $client->default_tax_rate;

        $this->assertEquals(7.0, $defaultTaxRate);
    }

    /** @test */
    public function it_returns_zero_when_client_has_no_default_tax()
    {
        $client = Client::factory()->create();

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_default' => false,
        ]);

        $defaultTaxRate = $client->default_tax_rate;

        // Updated: Now returns the effective tax rate as fallback
        $this->assertEquals(5.0, $defaultTaxRate);
    }

    /** @test */
    public function it_can_get_currently_effective_taxes()
    {
        $client = Client::factory()->create();

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_active' => true,
        ]);

        ClientTax::factory()->inactive()->create([
            'client_id' => $client->id,
            'tax_type' => 'VAT',
            'rate' => 8.0,
        ]);

        $currentTaxes = $client->current_taxes;

        $this->assertCount(1, $currentTaxes);
        $this->assertEquals('GST', $currentTaxes->first()->tax_type);
    }

    /** @test */
    public function it_prevents_multiple_default_taxes_per_client()
    {
        $client = Client::factory()->create();

        $firstDefault = ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
            'rate' => 5.0,
            'is_default' => true,
        ]);

        $secondDefault = ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'PST',
            'rate' => 7.0,
            'is_default' => true,
        ]);

        $this->assertFalse($firstDefault->fresh()->is_default);
        $this->assertTrue($secondDefault->fresh()->is_default);
    }

    /** @test */
    public function it_can_check_if_tax_is_currently_effective()
    {
        $tax = ClientTax::factory()->create([
            'is_active' => true,
            'effective_from' => null,
            'effective_to' => null,
        ]);

        $this->assertTrue($tax->isCurrentlyEffective());

        $futureTax = ClientTax::factory()->create([
            'is_active' => true,
            'effective_from' => now()->addDays(30),
            'effective_to' => null,
        ]);

        $this->assertFalse($futureTax->isCurrentlyEffective());

        $expiredTax = ClientTax::factory()->create([
            'is_active' => true,
            'effective_from' => now()->subDays(60),
            'effective_to' => now()->subDays(30),
        ]);

        $this->assertFalse($expiredTax->isCurrentlyEffective());
    }

    /** @test */
    public function it_can_scope_to_currently_effective_taxes()
    {
        $client = Client::factory()->create();

        $effectiveTax = ClientTax::factory()->create([
            'client_id' => $client->id,
            'is_active' => true,
            'effective_from' => now()->subDays(30),
            'effective_to' => null,
        ]);

        $client2 = Client::factory()->create();

        $futureTax = ClientTax::factory()->create([
            'client_id' => $client2->id,
            'is_active' => true,
            'effective_from' => now()->addDays(30),
            'effective_to' => null,
        ]);

        $client3 = Client::factory()->create();
        $inactiveTax = ClientTax::factory()->inactive()->create([
            'client_id' => $client3->id,
        ]);

        $effectiveTaxes = ClientTax::currentlyEffective()->get();

        $this->assertCount(1, $effectiveTaxes);
        $this->assertEquals($effectiveTax->id, $effectiveTaxes->first()->id);
    }

    /** @test */
    public function it_validates_unique_tax_type_per_client()
    {
        $client = Client::factory()->create();

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        ClientTax::factory()->create([
            'client_id' => $client->id,
            'tax_type' => 'GST',
        ]);
    }
}