<?php

namespace App\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BillingProfileShow extends Component
{
    use AuthorizesRequests;

    public BillingProfile $billingProfile;

    public function mount(BillingProfile $billingProfile): void
    {
        $this->billingProfile = $billingProfile;
        $this->authorize('view', $billingProfile);
    }

    public function setDefault(): void
    {
        DB::transaction(function () {
            // Unset current default
            BillingProfile::where('is_default', true)->update(['is_default' => false]);
            
            // Set new default
            $this->billingProfile->update(['is_default' => true]);
        });

        session()->flash('message', 'Default billing profile updated successfully.');
        $this->redirect(route('billing-profiles.show', $this->billingProfile->id), navigate: true);
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->billingProfile);
        $this->billingProfile->delete();

        session()->flash('message', 'Billing profile deleted successfully.');
        $this->redirect(route('billing-profiles.index'), navigate: true);
    }

    public function restore(): void
    {
        $this->authorize('restore', $this->billingProfile);
        $this->billingProfile->restore();

        session()->flash('message', 'Billing profile restored successfully.');
        $this->redirect(route('billing-profiles.show', $this->billingProfile->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.billing-profiles.billing-profile-show');
    }
}