<?php

namespace App\Livewire\Dashboard;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use App\Services\CurrencyConverter;
use Livewire\Attributes\Computed;
use Livewire\Component;

class FinancialSummary extends Component
{
    use RefreshesOnCurrencyChange;
    #[Computed]
    public function totals(): array
    {
        $converter = app(CurrencyConverter::class);
        $reporting = $converter->reportingCurrency(auth()->user());

        $totalRevenue = (float) Payment::with('project:id,currency')->get()->sum(function ($payment) use ($converter, $reporting) {
            return $converter->convert((float) $payment->amount, $payment->project?->currency, $reporting);
        });

        $thisMonthRevenue = (float) Payment::with('project:id,currency')
            ->whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->get()
            ->sum(function ($payment) use ($converter, $reporting) {
                return $converter->convert((float) $payment->amount, $payment->project?->currency, $reporting);
            });

        $projects = Project::withSum('payments', 'amount')->get();
        $totalOutstanding = (float) $projects->sum(function ($project) use ($converter, $reporting) {
            $budget = (float) ($project->budget ?? 0);
            $paid = (float) ($project->payments_sum_amount ?? 0);
            $outstanding = max(0, $budget - $paid);
            return $converter->convert($outstanding, $project->currency, $reporting);
        });

        return [
            'total_revenue' => $totalRevenue,
            'this_month' => $thisMonthRevenue,
            'total_outstanding' => $totalOutstanding,
            'reporting_currency' => $reporting->value,
        ];
    }

    public function render()
    {
        return view('livewire.dashboard.financial-summary');
    }
}
