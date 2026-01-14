<?php

namespace Tests\Feature\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillingProfileFormTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_create_billing_profile(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class)
            ->set('name', 'Test Company')
            ->set('email', 'test@company.com')
            ->set('default_currency', 'CAD')
            ->call('save');

        $this->assertDatabaseHas('billing_profiles', [
            'name' => 'Test Company',
            'email' => 'test@company.com',
            'default_currency' => 'CAD',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_validation_for_required_fields(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class)
            ->set('name', '')
            ->set('default_currency', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required'])
            ->assertHasErrors(['default_currency' => 'required']);
    }

    public function test_validation_for_email_format(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class)
            ->set('name', 'Test Company')
            ->set('default_currency', 'CAD')
            ->set('email', 'invalid-email')
            ->call('save')
            ->assertHasErrors(['email' => 'email']);
    }

    public function test_when_setting_default_it_unsets_previous_default(): void
    {
        $existingDefault = BillingProfile::factory()->create(['name' => 'Old Default', 'is_default' => true, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class)
            ->set('name', 'New Default')
            ->set('default_currency', 'CAD')
            ->set('is_default', true)
            ->call('save');

        $this->assertFalse($existingDefault->fresh()->is_default);
        $this->assertDatabaseHas('billing_profiles', [
            'name' => 'New Default',
            'is_default' => true,
        ]);
    }

    public function test_can_edit_existing_billing_profile(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Original Name', 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class, ['billingProfileId' => $profile->id])
            ->set('name', 'Updated Name')
            ->set('email', 'updated@company.com')
            ->set('default_currency', 'USD')
            ->call('save');

        $this->assertDatabaseHas('billing_profiles', [
            'id' => $profile->id,
            'name' => 'Updated Name',
            'email' => 'updated@company.com',
            'default_currency' => 'USD',
            'updated_by' => $this->user->id,
        ]);
    }

    public function test_redirects_to_show_page_after_creation(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class)
            ->set('name', 'Test Company')
            ->set('default_currency', 'CAD')
            ->call('save')
            ->assertRedirect(route('billing-profiles.show', BillingProfile::latest('id')->first()->id));
    }

    public function test_redirects_to_show_page_after_update(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class, ['billingProfileId' => $profile->id])
            ->set('name', 'Updated Name')
            ->set('default_currency', 'CAD')
            ->call('save')
            ->assertRedirect(route('billing-profiles.show', $profile->id));
    }

    public function test_ensures_only_one_default_profile(): void
    {
        $profile1 = BillingProfile::factory()->create(['name' => 'Profile 1', 'is_default' => true, 'created_by' => $this->user->id]);
        $profile2 = BillingProfile::factory()->create(['name' => 'Profile 2', 'is_default' => false, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileForm::class, ['billingProfileId' => $profile2->id])
            ->set('is_default', true)
            ->call('save');

        $this->assertEquals(1, BillingProfile::where('is_default', true)->count());
        $this->assertFalse($profile1->fresh()->is_default);
        $this->assertTrue($profile2->fresh()->is_default);
    }
}