<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\On;

trait RefreshesOnCurrencyChange
{
    #[On('reportingCurrencyUpdated')]
    public function refreshOnCurrencyChange(): void
    {
        $this->dispatch('$refresh');
    }
}
