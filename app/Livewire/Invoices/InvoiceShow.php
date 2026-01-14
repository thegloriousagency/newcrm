<?php

namespace App\Livewire\Invoices;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Billing\Services\InvoiceStateService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class InvoiceShow extends Component
{
    public Invoice $invoice;

    public string $tab = 'details';

    public bool $confirmingIssue = false;

    public bool $confirmingVoid = false;

    public bool $confirmingMarkPaid = false;

    public ?string $errorMessage = null;
    public bool $isLoading = false;
    public string $loadingAction = '';

    public string $itemDescription = '';

    public $itemQuantity = 1;

    public $itemUnitPrice = 0;

    public $itemTaxRate = null;

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);
        $this->invoice = $this->loadInvoice($invoice->id);
    }

    protected function loadInvoice(int $invoiceId): Invoice
    {
        return Invoice::with([
            'items',
            'project.client',
            'client',
            'billingProfile',
            'activities.causer',
        ])->findOrFail($invoiceId);
    }

    public function confirmIssue(): void
    {
        $this->authorize('issue', $this->invoice);
        $this->confirmingIssue = true;
        $this->errorMessage = null;
        $this->isLoading = false;
        $this->dispatch('open-modal', 'confirm-invoice-issue');
    }

    public function issue(InvoiceStateService $stateService): void
    {
        $this->authorize('issue', $this->invoice);

        try {
            $this->isLoading = true;
            $this->loadingAction = 'issuing';

            $this->invoice = $stateService->issue($this->invoice);

            $this->confirmingIssue = false;
            $this->errorMessage = null;
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');

            session()->flash('message', 'Invoice issued successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingIssue = false;
            $this->errorMessage = collect($e->errors())->flatten()->first();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');
        } catch (\Exception $e) {
            $this->confirmingIssue = false;
            $this->errorMessage = $e->getMessage();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');
        }
    }

    public function confirmVoid(): void
    {
        $this->authorize('void', $this->invoice);
        $this->confirmingVoid = true;
        $this->errorMessage = null;
        $this->isLoading = false;
        $this->dispatch('open-modal', 'confirm-invoice-void');
    }

    public function void(InvoiceStateService $stateService): void
    {
        $this->authorize('void', $this->invoice);

        try {
            $this->isLoading = true;
            $this->loadingAction = 'voiding';

            $this->invoice = $stateService->void($this->invoice);

            $this->confirmingVoid = false;
            $this->errorMessage = null;
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');

            session()->flash('message', 'Invoice voided successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingVoid = false;
            $this->errorMessage = collect($e->errors())->flatten()->first();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');
        } catch (\Exception $e) {
            $this->confirmingVoid = false;
            $this->errorMessage = $e->getMessage();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');
        }
    }

    public function confirmMarkPaid(): void
    {
        $this->authorize('markPaid', $this->invoice);
        $this->confirmingMarkPaid = true;
        $this->errorMessage = null;
        $this->isLoading = false;
        $this->dispatch('open-modal', 'confirm-invoice-mark-paid');
    }

    public function markPaid(InvoiceStateService $stateService): void
    {
        $this->authorize('markPaid', $this->invoice);

        try {
            $this->isLoading = true;
            $this->loadingAction = 'marking_paid';

            $this->invoice = $stateService->markPaid($this->invoice);

            $this->confirmingMarkPaid = false;
            $this->errorMessage = null;
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');

            session()->flash('message', 'Invoice marked as paid successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingMarkPaid = false;
            $this->errorMessage = collect($e->errors())->flatten()->first();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');
        } catch (\Exception $e) {
            $this->confirmingMarkPaid = false;
            $this->errorMessage = $e->getMessage();
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');
        }
    }

    public function addItem(): void
    {
        $this->authorize('addItems', $this->invoice);

        if (! $this->invoice->isDraft()) {
            $this->errorMessage = 'Only draft invoices can be edited.';
            return;
        }

        $validated = $this->validate([
            'itemDescription' => ['required', 'string', 'max:5000'],
            'itemQuantity' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'itemUnitPrice' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        InvoiceItem::create([
            'invoice_id' => $this->invoice->id,
            'description' => $validated['itemDescription'],
            'quantity' => $validated['itemQuantity'],
            'unit_price' => $validated['itemUnitPrice'],
            'tax_rate' => $this->invoice->tax_rate,
        ]);

        $this->invoice = $this->loadInvoice($this->invoice->id);
        $this->reset(['itemDescription', 'itemQuantity', 'itemUnitPrice']);
        $this->itemTaxRate = $this->invoice->tax_rate;
        $this->errorMessage = null;

        session()->flash('message', 'Line item added');
    }

    public function statusBadgeColor(string|\App\Domain\Shared\Enums\InvoiceStatus $status): string
    {
        $statusValue = $status instanceof \App\Domain\Shared\Enums\InvoiceStatus ? $status->value : $status;
        
        return match ($statusValue) {
            'draft' => 'gray',
            'issued' => 'blue',
            'paid' => 'green',
            'void' => 'red',
            default => 'gray',
        };
    }

    public function activityTypeLabel(string $type): string
    {
        return match ($type) {
            'created' => 'Created',
            'issued' => 'Issued',
            'voided' => 'Voided',
            'paid' => 'Marked as Paid',
            'updated' => 'Updated',
            'item_added' => 'Item Added',
            'item_updated' => 'Item Updated',
            'item_deleted' => 'Item Deleted',
            'deleted' => 'Deleted',
            default => ucfirst($type),
        };
    }

    public function activityIcon(string $type): string
    {
        return match ($type) {
            'created' => 'plus-circle',
            'issued' => 'document-check',
            'voided' => 'x-circle',
            'paid' => 'check-circle',
            'updated' => 'pencil',
            'item_added' => 'plus',
            'item_updated' => 'pencil-square',
            'item_deleted' => 'trash',
            'deleted' => 'trash',
            default => 'document-text',
        };
    }

    public function render()
    {
        return view('livewire.invoices.show');
    }
}
