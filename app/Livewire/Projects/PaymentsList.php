<?php

namespace App\Livewire\Projects;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Livewire\Concerns\RefreshesOnCurrencyChange;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PaymentsList extends Component
{
    use RefreshesOnCurrencyChange;
    public Project $project;
    public bool $showPaymentForm = false;
    public ?int $confirmingDeleteId = null;

    public ?float $amount = null;
    public ?string $payment_date = null;
    public ?string $payment_method = null;
    public ?string $reference_number = null;
    public ?string $notes = null;

    public function mount(int $projectId): void
    {
        $this->project = Project::with(['payments.receivedBy'])->findOrFail($projectId);
        $this->payment_date = now()->toDateString();
    }

    public function togglePaymentForm(): void
    {
        $this->showPaymentForm = ! $this->showPaymentForm;
    }

    protected function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function addPayment(): void
    {
        $validated = $this->validate();

        $this->project->payments()->create($validated);
        $this->reset(['amount', 'payment_method', 'reference_number', 'notes']);
        $this->payment_date = now()->toDateString();
        $this->showPaymentForm = false;
        $this->project->load('payments.receivedBy');

        session()->flash('message', 'Payment recorded successfully');
    }

    public function confirmDelete(int $paymentId): void
    {
        $this->confirmingDeleteId = $paymentId;
        $this->dispatch('open-modal', 'confirm-payment-delete');
    }

    public function deletePayment(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        Payment::findOrFail($this->confirmingDeleteId)->delete();
        $this->confirmingDeleteId = null;
        $this->dispatch('close-modal', 'confirm-payment-delete');
        $this->project->load('payments.receivedBy');

        session()->flash('message', 'Payment deleted successfully');
    }

    public function paymentMethods(): array
    {
        return Payment::METHODS;
    }

    public function paymentSummary(): array
    {
        $totalPaid = (float) $this->project->payments->sum('amount');
        $budget = (float) ($this->project->budget ?? 0);
        $outstanding = $budget - $totalPaid;
        $progress = $budget > 0 ? ($totalPaid / $budget) * 100 : 0;

        return [
            'contract_price' => $budget,
            'total_paid' => $totalPaid,
            'outstanding' => $outstanding,
            'progress' => (int) min(100, max(0, round($progress))),
        ];
    }

    public function render()
    {
        return view('livewire.projects.payments-list');
    }
}
