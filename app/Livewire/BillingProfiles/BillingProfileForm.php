<?php

namespace App\Livewire\BillingProfiles;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Shared\Enums\Currency;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BillingProfileForm extends Component
{
    use AuthorizesRequests;

    public ?BillingProfile $billingProfile = null;
    public bool $editing = false;

    public string $name = '';
    public string $legal_name = '';
    public string $email = '';
    public string $phone = '';
    public string $website = '';
    public string $address_line1 = '';
    public string $address_line2 = '';
    public string $city = '';
    public string $state = '';
    public string $postal_code = '';
    public string $country = '';
    public string $tax_id_label = '';
    public string $tax_id_value = '';
    public string $default_currency = 'CAD';
    public bool $is_default = false;

    public function mount(?int $billingProfileId = null): void
    {
        if ($billingProfileId) {
            $this->billingProfile = BillingProfile::findOrFail($billingProfileId);
            $this->authorize('update', $this->billingProfile);
            $this->editing = true;
            $this->loadBillingProfile();
        } else {
            $this->authorize('create', BillingProfile::class);
        }
    }

    protected function loadBillingProfile(): void
    {
        $this->name = $this->billingProfile->name ?? '';
        $this->legal_name = $this->billingProfile->legal_name ?? '';
        $this->email = $this->billingProfile->email ?? '';
        $this->phone = $this->billingProfile->phone ?? '';
        $this->website = $this->billingProfile->website ?? '';
        $this->address_line1 = $this->billingProfile->address_line1 ?? '';
        $this->address_line2 = $this->billingProfile->address_line2 ?? '';
        $this->city = $this->billingProfile->city ?? '';
        $this->state = $this->billingProfile->state ?? '';
        $this->postal_code = $this->billingProfile->postal_code ?? '';
        $this->country = $this->billingProfile->country ?? '';
        $this->tax_id_label = $this->billingProfile->tax_id_label ?? '';
        $this->tax_id_value = $this->billingProfile->tax_id_value ?? '';
        $this->default_currency = $this->billingProfile->default_currency?->value ?? 'CAD';
        $this->is_default = $this->billingProfile->is_default ?? false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'website' => 'nullable|url|max:255',
            'address_line1' => 'nullable|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'tax_id_label' => 'nullable|string|max:100',
            'tax_id_value' => 'nullable|string|max:100',
            'default_currency' => 'required|in:CAD,USD',
            'is_default' => 'boolean',
        ]);

        $billingProfile = DB::transaction(function () use ($validated) {
            if ($this->is_default) {
                // Unset current default
                BillingProfile::where('is_default', true)->update(['is_default' => false]);
            }

            if ($this->editing) {
                $this->billingProfile->update($validated);
                session()->flash('message', 'Billing profile updated successfully.');
                return $this->billingProfile;
            } else {
                $billingProfile = BillingProfile::create($validated);
                session()->flash('message', 'Billing profile created successfully.');
                return $billingProfile;
            }
        });

        $this->redirect(route('billing-profiles.show', $billingProfile->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.billing-profiles.billing-profile-form', [
            'currencies' => Currency::cases(),
        ]);
    }
}
