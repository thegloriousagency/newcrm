<?php

namespace Tests\Feature;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Shared\Enums\Currency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_list_billing_profiles(): void
    {
        BillingProfile::factory()->count(3)->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/billing-profiles');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_billing_profile(): void
    {
        $data = [
            'name' => 'Test Company',
            'legal_name' => 'Test Company Inc.',
            'email' => 'billing@test.com',
            'phone' => '+1234567890',
            'address_line1' => '123 Main St',
            'city' => 'Toronto',
            'state' => 'ON',
            'postal_code' => 'M1M 1M1',
            'country' => 'Canada',
            'tax_id_label' => 'GST/HST Number',
            'tax_id_value' => '123456789RT0001',
            'default_currency' => 'CAD',
            'is_default' => true,
        ];

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/billing-profiles', $data);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'Test Company']);

        $this->assertDatabaseHas('billing_profiles', [
            'name' => 'Test Company',
            'is_default' => true,
        ]);
    }

    public function test_can_view_billing_profile(): void
    {
        $billingProfile = BillingProfile::factory()->create();

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/billing-profiles/{$billingProfile->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => $billingProfile->name]);
    }

    public function test_can_update_billing_profile(): void
    {
        $billingProfile = BillingProfile::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/v1/billing-profiles/{$billingProfile->id}", [
                'name' => 'Updated Company Name',
            ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Updated Company Name']);

        $this->assertDatabaseHas('billing_profiles', [
            'id' => $billingProfile->id,
            'name' => 'Updated Company Name',
        ]);
    }

    public function test_can_delete_billing_profile(): void
    {
        $billingProfile = BillingProfile::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/billing-profiles/{$billingProfile->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('billing_profiles', [
            'id' => $billingProfile->id,
        ]);
    }

    public function test_can_restore_deleted_billing_profile(): void
    {
        $billingProfile = BillingProfile::factory()->create([
            'created_by' => $this->user->id,
        ]);
        $billingProfile->delete();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/v1/billing-profiles/{$billingProfile->id}/restore");

        $response->assertStatus(200);

        $this->assertDatabaseHas('billing_profiles', [
            'id' => $billingProfile->id,
            'deleted_at' => null,
        ]);
    }

    public function test_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/billing-profiles', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'default_currency']);
    }

    public function test_validates_email_format(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/billing-profiles', [
                'name' => 'Test',
                'email' => 'invalid-email',
                'default_currency' => 'CAD',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_cannot_delete_billing_profile_not_created_by_user(): void
    {
        $otherUser = User::factory()->create();
        $billingProfile = BillingProfile::factory()->create([
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/billing-profiles/{$billingProfile->id}");

        $response->assertStatus(403);
    }

    public function test_activity_is_logged_on_creation(): void
    {
        $data = [
            'name' => 'Test Company',
            'default_currency' => 'CAD',
        ];

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/billing-profiles', $data);

        $this->assertDatabaseHas('activities', [
            'type' => 'created',
            'subject_type' => BillingProfile::class,
        ]);
    }
}
