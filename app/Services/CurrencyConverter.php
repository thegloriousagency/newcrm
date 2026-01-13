<?php

namespace App\Services;

use App\Domain\Shared\Enums\Currency;
use App\Domain\Shared\Models\ExchangeRate;
use App\Models\User;

class CurrencyConverter
{
    protected array $rateCache = [];

    public function reportingCurrency(User $user): Currency
    {
        return $user->reporting_currency instanceof Currency
            ? $user->reporting_currency
            : Currency::CAD;
    }

    public function convert(float $amount, Currency $from, Currency $to): float
    {
        if ($from === $to) {
            return $amount;
        }

        $rate = $this->rate($from, $to);

        return $rate ? $amount * $rate : $amount;
    }

    public function rate(Currency $from, Currency $to): ?float
    {
        if ($from === $to) {
            return 1.0;
        }

        $key = $from->value.'_'.$to->value;
        if (array_key_exists($key, $this->rateCache)) {
            return $this->rateCache[$key];
        }

        $rate = ExchangeRate::query()
            ->where('base_currency', $from->value)
            ->where('quote_currency', $to->value)
            ->value('rate');

        $this->rateCache[$key] = $rate !== null ? (float) $rate : null;

        return $this->rateCache[$key];
    }

    public function format(float $amount, Currency $currency): string
    {
        return $currency->symbol().number_format($amount, 2);
    }
}
