<?php

namespace App\Livewire\Settings;

use App\Domain\Shared\Enums\Currency;
use App\Domain\Shared\Models\ExchangeRate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class AccountSettings extends Component
{
    public string $email = '';
    public string $currentPasswordForEmail = '';
    public string $currentPassword = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $reportingCurrency = 'CAD';
    public ?string $usdToCadRate = null;
    public ?string $cadToUsdRate = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->email = $user->email;
        $this->reportingCurrency = $user->reporting_currency?->value ?? 'CAD';

        $this->usdToCadRate = ExchangeRate::query()
            ->where('base_currency', Currency::USD->value)
            ->where('quote_currency', Currency::CAD->value)
            ->value('rate');

        $this->cadToUsdRate = ExchangeRate::query()
            ->where('base_currency', Currency::CAD->value)
            ->where('quote_currency', Currency::USD->value)
            ->value('rate');
    }

    public function updateEmail(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'currentPasswordForEmail' => ['required', 'string', 'current_password'],
        ]);

        $user->forceFill([
            'email' => $validated['email'],
            'email_verified_at' => null,
        ])->save();

        $this->currentPasswordForEmail = '';

        session()->flash('message', 'Email updated successfully.');
    }

    public function updatePassword(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'currentPassword' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        Auth::logoutOtherDevices($validated['currentPassword']);

        $this->reset(['currentPassword', 'password', 'password_confirmation']);

        session()->flash('message', 'Password updated successfully.');
    }

    public function updateCurrencySettings(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'reportingCurrency' => ['required', new Enum(Currency::class)],
            'usdToCadRate' => ['nullable', 'numeric', 'min:0.000001'],
            'cadToUsdRate' => ['nullable', 'numeric', 'min:0.000001'],
        ]);

        if (($validated['usdToCadRate'] && ! $validated['cadToUsdRate']) || (! $validated['usdToCadRate'] && $validated['cadToUsdRate'])) {
            $this->addError('usdToCadRate', 'Provide both USD → CAD and CAD → USD rates.');
            $this->addError('cadToUsdRate', 'Provide both USD → CAD and CAD → USD rates.');
            return;
        }

        $user->forceFill(['reporting_currency' => $validated['reportingCurrency']])->save();

        if ($validated['usdToCadRate']) {
            ExchangeRate::updateOrCreate(
                [
                    'base_currency' => Currency::USD->value,
                    'quote_currency' => Currency::CAD->value,
                ],
                [
                    'rate' => $validated['usdToCadRate'],
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]
            );
        }

        if ($validated['cadToUsdRate']) {
            ExchangeRate::updateOrCreate(
                [
                    'base_currency' => Currency::CAD->value,
                    'quote_currency' => Currency::USD->value,
                ],
                [
                    'rate' => $validated['cadToUsdRate'],
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]
            );
        }

        $this->dispatch('reportingCurrencyUpdated');

        session()->flash('message', 'Currency settings updated successfully.');
    }

    public function render()
    {
        return view('livewire.settings.account-settings');
    }
}
