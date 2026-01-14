<?php

namespace App\Livewire\Clients;

use App\Domain\Billing\Models\ClientTax;
use App\Domain\Client\Models\Client;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ClientTaxManager extends Component
{
    public Client $client;
    public array $taxes = [];
    public array $form = [
        'tax_type' => '',
        'rate' => 0.0,
        'is_default' => false,
        'is_active' => true,
        'description' => '',
        'effective_from' => null,
        'effective_to' => null,
    ];
    public ?int $editingTaxId = null;
    public bool $showForm = false;
    public string $search = '';

    protected $listeners = ['refreshTaxes' => '$refresh'];

    protected function rules(): array
    {
        $rules = [
            'form.tax_type' => ['required', 'string', 'max:100'],
            'form.rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d+(\.\d{1,3})?$/'],
            'form.is_default' => ['boolean'],
            'form.is_active' => ['boolean'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.effective_from' => ['nullable', 'date'],
            'form.effective_to' => ['nullable', 'date', 'after:form.effective_from'],
        ];

        // Rate must be unique per client and tax type when active
        if ($this->showForm && ($this->form['tax_type'] ?? false)) {
            $rules['form.rate'][] = Rule::unique(ClientTax::class, 'rate')
                ->where('client_id', $this->client->id)
                ->where('tax_type', $this->form['tax_type'])
                ->where('is_active', true)
                ->ignore($this->editingTaxId);
        }

        return $rules;
    }

    public function mount(Client $client): void
    {
        $this->client = $client;
        $this->loadTaxes();
    }

    public function loadTaxes(): void
    {
        $query = $this->client->clientTaxes()->latest();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('tax_type', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        $this->taxes = $query->get()->toArray();
    }

    public function updatedSearch(): void
    {
        $this->loadTaxes();
    }

    public function showCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
        $this->editingTaxId = null;
    }

    public function editTax(int $taxId): void
    {
        $tax = ClientTax::findOrFail($taxId);
        
        if ($tax->client_id !== $this->client->id) {
            abort(403);
        }

        $this->resetForm();
        $this->editingTaxId = $taxId;
        $this->showForm = true;
        
        $this->form = [
            'tax_type' => $tax->tax_type,
            'rate' => (float) $tax->rate,
            'is_default' => $tax->is_default,
            'is_active' => $tax->is_active,
            'description' => $tax->description ?? '',
            'effective_from' => $tax->effective_from?->format('Y-m-d'),
            'effective_to' => $tax->effective_to?->format('Y-m-d'),
        ];
    }

    public function saveTax(): void
    {
        $this->validate();

        $validated = $this->form;
        
        // Convert rate to decimal
        $validated['rate'] = (float) $validated['rate'];
        
        // Convert date strings to Carbon instances
        if ($validated['effective_from']) {
            $validated['effective_from'] = \Carbon\Carbon::parse($validated['effective_from']);
        }
        if ($validated['effective_to']) {
            $validated['effective_to'] = \Carbon\Carbon::parse($validated['effective_to']);
        }

        if ($this->editingTaxId) {
            $tax = ClientTax::findOrFail($this->editingTaxId);
            $tax->update($validated);
            session()->flash('message', 'Tax rate updated successfully');
        } else {
            $tax = $this->client->clientTaxes()->create($validated);
            session()->flash('message', 'Tax rate created successfully');
        }

        $this->resetForm();
        $this->showForm = false;
        $this->loadTaxes();
    }

    public function toggleActive(int $taxId): void
    {
        $tax = ClientTax::findOrFail($taxId);
        
        if ($tax->client_id !== $this->client->id) {
            abort(403);
        }

        $tax->update(['is_active' => !$tax->is_active]);
        
        session()->flash('message', $tax->is_active ? 'Tax rate activated' : 'Tax rate deactivated');
        $this->loadTaxes();
    }

    public function setAsDefault(int $taxId): void
    {
        $tax = ClientTax::findOrFail($taxId);
        
        if ($tax->client_id !== $this->client->id) {
            abort(403);
        }

        $tax->update(['is_default' => true]);
        
        session()->flash('message', 'Tax rate set as default');
        $this->loadTaxes();
    }

    public function deleteTax(int $taxId): void
    {
        $tax = ClientTax::findOrFail($taxId);
        
        if ($tax->client_id !== $this->client->id) {
            abort(403);
        }

        $tax->delete();
        
        session()->flash('message', 'Tax rate deleted successfully');
        $this->loadTaxes();
    }

    public function resetForm(): void
    {
        $this->form = [
            'tax_type' => '',
            'rate' => 0.0,
            'is_default' => false,
            'is_active' => true,
            'description' => '',
            'effective_from' => null,
            'effective_to' => null,
        ];
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
        $this->editingTaxId = null;
    }

    public function render()
    {
        return view('livewire.clients.client-tax-manager');
    }
}