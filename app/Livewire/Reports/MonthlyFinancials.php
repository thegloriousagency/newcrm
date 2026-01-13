<?php

namespace App\Livewire\Reports;

use App\Domain\Project\Models\Payment;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use App\Services\CurrencyConverter;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class MonthlyFinancials extends Component
{
    use WithPagination;
    use RefreshesOnCurrencyChange;

    public int $selectedYear;
    public int $selectedMonth;

    public function mount(): void
    {
        $this->selectedYear = (int) now()->year;
        $this->selectedMonth = (int) now()->month;
    }

    public function updatedSelectedYear(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedMonth(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function payments()
    {
        return Payment::with(['project.client'])
            ->inMonth($this->selectedYear, $this->selectedMonth)
            ->orderByDesc('payment_date')
            ->paginate(15);
    }

    #[Computed]
    public function summary(): array
    {
        $converter = app(CurrencyConverter::class);
        $reporting = $converter->reportingCurrency(auth()->user());
        $collection = $this->payments->getCollection();
        $total = (float) $collection->sum(function ($payment) use ($converter, $reporting) {
            return $converter->convert((float) $payment->amount, $payment->project?->currency, $reporting);
        });
        $count = $collection->count();
        $average = $count > 0 ? $total / $count : 0.0;
        $max = $count > 0 ? (float) $collection->max(function ($payment) use ($converter, $reporting) {
            return $converter->convert((float) $payment->amount, $payment->project?->currency, $reporting);
        }) : 0.0;

        return [
            'total' => $total,
            'count' => $count,
            'average' => $average,
            'max' => $max,
            'reporting_currency' => $reporting->value,
        ];
    }

    public function years(): array
    {
        $current = (int) now()->year;
        return range($current, $current - 4);
    }

    public function months(): array
    {
        return [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December',
        ];
    }

    public function render()
    {
        return view('livewire.reports.monthly-financials');
    }
}
