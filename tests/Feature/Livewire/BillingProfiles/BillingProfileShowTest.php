<?php

namespace Tests\Feature\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillingProfileShowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_renders_billing_profile_show_page(): void
    {
        $profile = BillingProfile::factory()->create([
            'name' => 'Test Company',
            'email' => 'test@company.com',
            'phone' => '+1-555-123-4567',
            'created_by' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertSee('Test Company')
            ->assertSee('test@company.com')
            ->assertSee('+1-555-123-4567');
    }

    public function test_shows_default_badge_for_default_profile(): void
    {
        $profile = BillingProfile::factory()->create([
            'name' => 'Default Profile',
            'is_default' => true,
            'created_by' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertSee('Default Profile')
            ->assertSee('Default Profile');
    }

    public function test_shows_deleted_badge_for_trashed_profile(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertSee('Deleted');
    }

    public function test_can_set_as_default_profile(): void
    {
        $existingDefault = BillingProfile::factory()->create(['name' => 'Old Default', 'is_default' => true, 'created_by' => $this->user->id]);
        $profile = BillingProfile::factory()->create(['name' => 'New Profile', 'is_default' => false, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->call('setDefault');

        $this->assertFalse($existingDefault->fresh()->is_default);
        $this->assertTrue($profile->fresh()->is_default);
    }

    public function test_hides_set_default_button_for_already_default_profile(): void
    {
        $profile = BillingProfile::factory()->create(['name' => 'Default Profile', 'is_default' => true, 'created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertDontSee('Set as Default');
    }

    public function test_can_delete_billing_profile(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->call('delete');

        $this->assertSoftDeleted($profile);
    }

    public function test_redirects_to_index_after_deletion(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->call('delete')
            ->assertRedirect(route('billing-profiles.index'));
    }

    public function test_can_restore_trashed_profile(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->call('restore');

        $this->assertDatabaseHas('billing_profiles', [
            'id' => $profile->id,
            'deleted_at' => null,
        ]);
    }

    public function test_redirects_back_to_show_after_restoration(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->call('restore')
            ->assertRedirect(route('billing-profiles.show', $profile->id));
    }

    public function test_shows_restore_button_for_trashed_profiles(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);
        $profile->delete();

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertSee('Restore')
            ->assertDontSee('Edit');
    }

    public function test_shows_edit_and_delete_buttons_for_active_profiles(): void
    {
        $profile = BillingProfile::factory()->create(['created_by' => $this->user->id]);

        Livewire::actingAs($this->user)
            ->test(\App\Livewire\BillingProfiles\BillingProfileShow::class, ['billingProfile' => $profile])
            ->assertSee('Edit')
            ->assertSee('Delete')
            ->assertDontSee('Restore');
    }
}