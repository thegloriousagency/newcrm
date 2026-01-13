@props([
    'amount',
    'currency',
    'showIndicator' => true,
])

@php
    $converter = app(\App\Services\CurrencyConverter::class);
    $user = auth()->user();
    $reporting = $user ? $converter->reportingCurrency($user) : \App\Domain\Shared\Enums\Currency::CAD;
    $original = $currency instanceof \App\Domain\Shared\Enums\Currency
        ? $currency
        : (\App\Domain\Shared\Enums\Currency::tryFrom((string) $currency) ?? \App\Domain\Shared\Enums\Currency::CAD);

    $value = $amount !== null ? (float) $amount : null;
    $converted = $value !== null ? $converter->convert($value, $original, $reporting) : null;
    $rate = $value !== null ? $converter->rate($original, $reporting) : null;
    $showConversion = $showIndicator && $value !== null && $original !== $reporting;
    $tooltip = $showConversion
        ? $converter->format($value, $original).' · rate '.number_format((float) $rate, 6)
        : '';
@endphp

<span class="inline-flex items-center gap-1">
    @if ($showConversion)
        <span
            class="text-gray-400"
            title="{{ $tooltip }}"
            aria-label="{{ $tooltip }}"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75 21 8.25l-4.5 4.5M21 8.25H9.75M7.5 20.25 3 15.75l4.5-4.5M3 15.75h11.25" />
            </svg>
        </span>
    @endif
    <span>{{ $converted !== null ? $converter->format($converted, $reporting) : '—' }}</span>
</span>
