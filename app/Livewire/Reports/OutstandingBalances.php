<?php

namespace App\Livewire\Reports;

use App\Domain\Project\Models\Project;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use App\Services\CurrencyConverter;
use Livewire\Attributes\Computed;
use Livewire\Component;

class OutstandingBalances extends Component
{
    use RefreshesOnCurrencyChange;
    public string $sortBy = 'outstanding';
    public string $sortDirection = 'desc';
    public bool $showOverdueOnly = false;

    public function sort(string $field): void
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
            return;
        }

        $this->sortBy = $field;
        $this->sortDirection = 'asc';
    }

    #[Computed]
    public function projects()
    {
        $converter = app(CurrencyConverter::class);
        $reporting = $converter->reportingCurrency(auth()->user());

        $projects = Project::with(['client', 'payments'])->get();

        $filtered = $projects->filter(function ($project) {
            $outstanding = $project->outstanding_balance;
            if ($outstanding <= 0) {
                return false;
            }

            if ($this->showOverdueOnly && $project->deadline && $project->deadline->isPast()) {
                return true;
            }

            return ! $this->showOverdueOnly;
        });

        $mapped = $filtered->map(function ($project) use ($converter, $reporting) {
            $project->converted_outstanding = $converter->convert(
                (float) $project->outstanding_balance,
                $project->currency,
                $reporting
            );
            $project->converted_budget = $converter->convert(
                (float) ($project->budget ?? 0),
                $project->currency,
                $reporting
            );
            $project->converted_paid = $converter->convert(
                (float) $project->total_paid,
                $project->currency,
                $reporting
            );

            return $project;
        });

        $sorted = $mapped->sortBy(function ($project) {
            return match ($this->sortBy) {
                'project' => $project->name,
                'client' => $project->client?->name,
                'outstanding' => $project->converted_outstanding,
                default => $project->converted_outstanding,
            };
        }, SORT_REGULAR, $this->sortDirection === 'desc');

        return $sorted->values();
    }

    #[Computed]
    public function totalOutstanding(): float
    {
        return (float) $this->projects->sum('converted_outstanding');
    }

    public function render()
    {
        return view('livewire.reports.outstanding-balances');
    }
}
