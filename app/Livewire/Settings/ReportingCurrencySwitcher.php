<?php

namespace App\Livewire\Settings;

use App\Domain\Shared\Enums\Currency;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ReportingCurrencySwitcher extends Component
{
    public string $reportingCurrency = 'CAD';

    public function mount(): void
    {
        $this->reportingCurrency = Auth::user()->reporting_currency?->value ?? 'CAD';
    }

    public function updatedReportingCurrency(): void
    {
        $user = Auth::user();

        if (! in_array($this->reportingCurrency, array_column(Currency::cases(), 'value'), true)) {
            $this->reportingCurrency = $user->reporting_currency?->value ?? 'CAD';
            return;
        }

        $user->forceFill(['reporting_currency' => $this->reportingCurrency])->save();

        $this->dispatch('reportingCurrencyUpdated');
    }

    #[On('reportingCurrencyUpdated')]
    public function syncReportingCurrency(): void
    {
        $this->reportingCurrency = Auth::user()->reporting_currency?->value ?? 'CAD';
    }

    public function render()
    {
        return view('livewire.settings.reporting-currency-switcher', [
            'options' => Currency::cases(),
        ]);
    }
}
