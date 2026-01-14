<?php

namespace Tests\Feature\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillingProfilesListTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_renders_billing_profiles_list(): void
    {
        $billingProfiles = BillingProfile::factory()->count(3)->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->assertSee($billingProfiles[0]->name)
            ->assertSee($billingProfiles[1]->name)
            ->assertSee($billingProfiles[2]->name);
    }

    public function test_shows_empty_state_when_no_profiles(): void
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->assertSee('No Billing Profiles')
            ->assertSee('Create your first billing profile')
            ->assertSee('Create First Profile');
    }

    public function test_can_search_billing_profiles(): void
    {
        $profile1 = BillingProfile::factory()->create(['name' => 'Company ABC', 'created_by' => $this->user->id]);
        $profile2 = BillingProfile::factory()->create(['name' => 'Personal XYZ', 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->set('search', 'ABC')
            ->assertSee($profile1->name)
            ->assertDontSee($profile2->name);
    }

    public function test_can_set_default_billing_profile(): void
    {
        $profile1 = BillingProfile::factory()->create(['name' => 'Profile 1', 'created_by' => $this->user->id]);
        $profile2 = BillingProfile::factory()->create(['name' => 'Profile 2', 'is_default' => true, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->call('setDefault', $profile1->id);

        $this->assertFalse($profile2->fresh()->is_default);
        $this->assertTrue($profile1->fresh()->is_default);
    }

    public function test_only_one_profile_can_be_default(): void
    {
        $profile1 = BillingProfile::factory()->create(['name' => 'Profile 1', 'created_by' => $this->user->id]);
        $profile2 = BillingProfile::factory()->create(['name' => 'Profile 2', 'is_default' => true, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->call('setDefault', $profile1->id);

        $this->assertEquals(1, BillingProfile::where('is_default', true)->count());
        $this->assertTrue($profile1->fresh()->is_default);
        $this->assertFalse($profile2->fresh()->is_default);
    }

    public function test_can_soft_delete_billing_profile(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Test Profile', 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->call('delete', $profile->id);

        $this->assertSoftDeleted($profile);
    }

    public function test_can_restore_billing_profile(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Test Profile', 'created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->set('showDeleted', true)
            ->call('restore', $profile->id);

        $this->assertDatabaseHas('billing_profiles', [
            'id' => $profile->id,
            'deleted_at' => null,
        ]);
    }

    public function test_shows_default_badge_for_default_profile(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Default Profile', 'is_default' => true, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->assertSee('Default')
            ->assertSee('Default Profile');
    }

    public function test_shows_deleted_profile_when_toggle_enabled(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Deleted Profile', 'created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfilesList::class)
            ->set('showDeleted', true)
            ->assertSee('Deleted Profile')
            ->assertSee('Deleted');
    }
}