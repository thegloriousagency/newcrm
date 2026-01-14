<?php

namespace App\Livewire\Invoices;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\Currency;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\Computed;
use Livewire\Component;

class InvoiceEdit extends Component
{
    public Invoice $invoice;

    public ?int $project_id = null;
    public ?int $billing_profile_id = null;
    public ?string $currency = null;
    public ?string $issue_date = null;
    public ?string $due_date = null;
    public ?string $notes = null;
    public ?string $client_message = null;

    public string $projectSearch = '';
    public bool $currencyManuallySet = false;

    public function mount(Invoice $invoice): void
    {
        $this->authorize('update', $invoice);
        $this->invoice = $invoice;

        // Populate form with existing invoice data
        $this->project_id = $invoice->project_id;
        $this->billing_profile_id = $invoice->billing_profile_id;
        $this->currency = $invoice->currency?->value ?? (string) $invoice->currency;
        $this->issue_date = $invoice->issue_date?->format('Y-m-d');
        $this->due_date = $invoice->due_date?->format('Y-m-d');
        $this->notes = $invoice->notes;
        $this->client_message = $invoice->client_message;
    }

    protected function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'billing_profile_id' => ['required', 'exists:billing_profiles,id'],
            'currency' => ['nullable', new Enum(Currency::class)],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'client_message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    #[Computed]
    public function billingProfiles(): Collection
    {
        return BillingProfile::orderBy('name')->get();
    }

    #[Computed]
    public function projectResults(): Collection
    {
        if (strlen($this->projectSearch) < 2) {
            return collect();
        }

        $search = $this->projectSearch;

        return Project::query()
            ->accessibleTo(auth()->user())
            ->with('client:id,name')
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where('name', 'like', "%{$search}%");
                    });
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'client_id', 'project_manager_id', 'created_by']);
    }

    #[Computed]
    public function selectedProject(): ?Project
    {
        if (!$this->project_id) {
            return null;
        }

        return Project::query()
            ->accessibleTo(auth()->user())
            ->with('client:id,name')
            ->find($this->project_id);
    }

    public function updatedBillingProfileId(): void
    {
        if (!$this->billing_profile_id) {
            return;
        }

        $profile = BillingProfile::find($this->billing_profile_id);
        if (!$profile) {
            return;
        }

        if (!$this->currencyManuallySet || $this->currency === null || $this->currency === '') {
            $this->currency = $profile->default_currency?->value
                ?? (string) $profile->default_currency;
        }
    }

    public function updatedCurrency(): void
    {
        $this->currencyManuallySet = true;
    }

    public function selectProject(int $projectId): void
    {
        $this->project_id = $projectId;
        $this->projectSearch = '';
    }

    public function clearProjectSelection(): void
    {
        $this->project_id = null;
        $this->projectSearch = '';
    }

    public function save(): void
    {
        $this->authorize('update', $this->invoice);

        if (!$this->invoice->isEditable()) {
            toast()->error('Only draft invoices can be edited.');
            return;
        }

        $validated = $this->validate();

        DB::transaction(function () use ($validated) {
            $project = Project::query()
                ->accessibleTo(auth()->user())
                ->with('client')
                ->findOrFail($validated['project_id']);

            $this->authorize('view', $project);

            $billingProfile = BillingProfile::findOrFail($validated['billing_profile_id']);

            $currency = $validated['currency']
                ?? $billingProfile->default_currency?->value
                ?? (string) $billingProfile->default_currency
                ?? 'CAD';

            $this->invoice->update([
                'project_id' => $project->id,
                'client_id' => $project->client_id,
                'billing_profile_id' => $billingProfile->id,
                'currency' => $currency,
                'issue_date' => $validated['issue_date'] ? \Carbon\Carbon::parse($validated['issue_date']) : null,
                'due_date' => $validated['due_date'] ? \Carbon\Carbon::parse($validated['due_date']) : null,
                'notes' => $validated['notes'] ?? null,
                'client_message' => $validated['client_message'] ?? null,
                'tax_label' => $project->client->defaultTaxLabel,
            ]);
        });

        toast()->success('Invoice updated');
        $this->redirect(route('invoices.show', $this->invoice->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.invoices.edit', [
            'currencyOptions' => Currency::cases(),
        ]);
    }
}