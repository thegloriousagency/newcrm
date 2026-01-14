<?php

namespace App\Livewire\Invoices;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceDocument;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Billing\Services\InvoicePdfService;
use App\Domain\Billing\Services\InvoiceStateService;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class InvoiceShow extends Component
{
    public Invoice $invoice;

    public string $tab = 'details';

    public bool $confirmingIssue = false;

    public bool $confirmingVoid = false;

    public bool $confirmingMarkPaid = false;

    public bool $isLoading = false;
    public string $loadingAction = '';

    // PDF generation state
    public bool $generatingPdf = false;
    public ?InvoiceDocument $latestPdf = null;
    public bool $pdfAvailable = false;
    public bool $pdfGenerationEnabled = false;

    public string $itemDescription = '';

    public $itemQuantity = 1;

    public $itemUnitPrice = 0;

    public $itemAmount = 0;

    public $itemTaxRate = null;

    public bool $itemIsFixedAmount = false;

    // Edit mode variables
    public ?int $editingItemId = null;
    public string $editDescription = '';
    public $editQuantity = 1;
    public $editUnitPrice = 0;
    public $editLineTotal = 0;
    public $editTaxRate = null;
    public bool $editIsFixedAmount = false;

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);
        $this->invoice = $this->loadInvoice($invoice->id);
        
        // Initialize PDF status
        $this->initializePdfState();
    }

    /**
     * Initialize PDF-related state
     */
    protected function initializePdfState(): void
    {
        $this->pdfGenerationEnabled = Config::get('invoice_pdf.enabled', false);
        $this->latestPdf = $this->invoice->latestPdf();
        $this->pdfAvailable = !is_null($this->latestPdf);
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
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');

            toast()->success('Invoice issued successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingIssue = false;
            toast()->error(collect($e->errors())->flatten()->first());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');
        } catch (\Exception $e) {
            $this->confirmingIssue = false;
            toast()->error($e->getMessage());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-issue');
        }
    }

    public function confirmVoid(): void
    {
        $this->authorize('void', $this->invoice);
        $this->confirmingVoid = true;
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
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');

            toast()->success('Invoice voided successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingVoid = false;
            toast()->error(collect($e->errors())->flatten()->first());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');
        } catch (\Exception $e) {
            $this->confirmingVoid = false;
            toast()->error($e->getMessage());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-void');
        }
    }

    public function confirmMarkPaid(): void
    {
        $this->authorize('markPaid', $this->invoice);
        $this->confirmingMarkPaid = true;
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
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');

            toast()->success('Invoice marked as paid successfully');

            $this->invoice = $this->loadInvoice($this->invoice->id);

            $this->dispatch('$refresh');
        } catch (ValidationException $e) {
            $this->confirmingMarkPaid = false;
            toast()->error(collect($e->errors())->flatten()->first());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');
        } catch (\Exception $e) {
            $this->confirmingMarkPaid = false;
            toast()->error($e->getMessage());
            $this->isLoading = false;
            $this->loadingAction = '';
            $this->dispatch('close-modal', 'confirm-invoice-mark-paid');
        }
    }

    public function addItem(): void
    {
        $this->authorize('addItems', $this->invoice);

        if (! $this->invoice->isDraft()) {
            toast()->error('Only draft invoices can be edited.');
            return;
        }

        // Validate based on whether it's fixed amount or standard
        if ($this->itemIsFixedAmount) {
            $validated = $this->validate([
                'itemDescription' => ['required', 'string', 'max:5000'],
                'itemAmount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            ]);

            // Create fixed amount item
            InvoiceItem::create([
                'invoice_id' => $this->invoice->id,
                'description' => $validated['itemDescription'],
                'quantity' => 0,
                'unit_price' => 0,
                'line_total' => $validated['itemAmount'],
                'tax_rate' => $this->itemTaxRate ?? $this->invoice->tax_rate,
            ]);
        } else {
            $validated = $this->validate([
                'itemDescription' => ['required', 'string', 'max:5000'],
                'itemQuantity' => ['required', 'numeric', 'min:0', 'max:999999.99'],
                'itemUnitPrice' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            ]);

            // Create standard item - observer will automatically calculate totals
            InvoiceItem::create([
                'invoice_id' => $this->invoice->id,
                'description' => $validated['itemDescription'],
                'quantity' => $validated['itemQuantity'],
                'unit_price' => $validated['itemUnitPrice'],
                'tax_rate' => $this->itemTaxRate ?? $this->invoice->tax_rate,
                'line_total' => 0, // Will be calculated by observer
            ]);
        }

        $this->invoice = $this->loadInvoice($this->invoice->id);
        $this->reset(['itemDescription', 'itemQuantity', 'itemUnitPrice', 'itemAmount', 'itemIsFixedAmount']);
        $this->itemTaxRate = $this->invoice->tax_rate;

        toast()->success('Line item added');
    }

    public function editItem(int $itemId): void
    {
        $this->authorize('addItems', $this->invoice);

        if (! $this->invoice->isDraft()) {
            toast()->error('Only draft invoices can be edited.');
            return;
        }

        $item = InvoiceItem::where('invoice_id', $this->invoice->id)->findOrFail($itemId);

        $this->editingItemId = $itemId;
        $this->editDescription = $item->description;
        $this->editQuantity = $item->quantity;
        $this->editUnitPrice = $item->unit_price;
        $this->editLineTotal = $item->line_total;
        $this->editTaxRate = $item->tax_rate;
        $this->editIsFixedAmount = $item->isFixedAmount();
    }

    public function updateItem(): void
    {
        $this->authorize('addItems', $this->invoice);

        if (! $this->invoice->isDraft()) {
            toast()->error('Only draft invoices can be edited.');
            return;
        }

        if (! $this->editingItemId) {
            return;
        }

        // Validate based on whether it's fixed amount or standard
        if ($this->editIsFixedAmount) {
            $validated = $this->validate([
                'editDescription' => ['required', 'string', 'max:5000'],
                'editLineTotal' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            ]);

            $item = InvoiceItem::where('invoice_id', $this->invoice->id)->findOrFail($this->editingItemId);
            $item->description = $validated['editDescription'];
            $item->quantity = 0;
            $item->unit_price = 0;
            $item->line_total = $validated['editLineTotal'];
            $item->tax_rate = $this->editTaxRate ?? $this->invoice->tax_rate;
        } else {
            $validated = $this->validate([
                'editDescription' => ['required', 'string', 'max:5000'],
                'editQuantity' => ['required', 'numeric', 'min:0', 'max:999999.99'],
                'editUnitPrice' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            ]);

            $item = InvoiceItem::where('invoice_id', $this->invoice->id)->findOrFail($this->editingItemId);
            $item->description = $validated['editDescription'];
            $item->quantity = $validated['editQuantity'];
            $item->unit_price = $validated['editUnitPrice'];
            $item->tax_rate = $this->editTaxRate ?? $this->invoice->tax_rate;
            $item->line_total = 0; // Will be calculated
        }

        // Calculate totals and save
        $item->calculateTotals();
        $item->save();

        $this->invoice = $this->loadInvoice($this->invoice->id);
        $this->cancelEdit();

        toast()->success('Line item updated');
    }

    public function deleteItem(int $itemId): void
    {
        $this->authorize('addItems', $this->invoice);

        if (! $this->invoice->isDraft()) {
            toast()->error('Only draft invoices can be edited.');
            return;
        }

        $item = InvoiceItem::where('invoice_id', $this->invoice->id)->findOrFail($itemId);
        $item->delete();

        $this->invoice = $this->loadInvoice($this->invoice->id);

        toast()->success('Line item deleted');
    }

    public function cancelEdit(): void
    {
        $this->editingItemId = null;
        $this->editDescription = '';
        $this->editQuantity = 1;
        $this->editUnitPrice = 0;
        $this->editLineTotal = 0;
        $this->editTaxRate = null;
        $this->editIsFixedAmount = false;
    }

    public function toggleFixedAmount(): void
    {
        $this->editIsFixedAmount = !$this->editIsFixedAmount;
        // Reset values when switching modes
        if ($this->editIsFixedAmount) {
            $this->editLineTotal = $this->editQuantity * $this->editUnitPrice;
            $this->editQuantity = 0;
            $this->editUnitPrice = 0;
        } else {
            if ($this->editLineTotal > 0) {
                $this->editQuantity = 1;
                $this->editUnitPrice = $this->editLineTotal;
            }
            $this->editLineTotal = 0;
        }
    }

    public function toggleItemFixedAmount(): void
    {
        $this->itemIsFixedAmount = !$this->itemIsFixedAmount;
        // Reset values when switching modes
        if ($this->itemIsFixedAmount) {
            $this->itemAmount = $this->itemQuantity * $this->itemUnitPrice;
            $this->itemQuantity = 0;
            $this->itemUnitPrice = 0;
        } else {
            if ($this->itemAmount > 0) {
                $this->itemQuantity = 1;
                $this->itemUnitPrice = $this->itemAmount;
            }
            $this->itemAmount = 0;
        }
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
            'pdf_generated' => 'document',
            'pdf_generation_failed' => 'exclamation-circle',
            default => 'document-text',
        };
    }

    /**
     * Generate PDF for the current invoice
     */
    public function generatePdf(InvoicePdfService $pdfService): void
    {
        $this->authorize('view', $this->invoice);

        if ($this->invoice->isDraft()) {
            toast()->error('PDF cannot be generated for draft invoices.');
            return;
        }

        if (!$this->pdfGenerationEnabled) {
            toast()->error('PDF generation is not available in this environment.');
            return;
        }

        $this->generatingPdf = true;

        try {
            // Generate PDF
            $pdfService->generate($this->invoice, auth()->user());

            // Refresh invoice data
            $this->invoice = $this->loadInvoice($this->invoice->id);
            $this->initializePdfState();

            toast()->success('PDF generated successfully');

        } catch (ValidationException $e) {
            toast()->error(collect($e->errors())->flatten()->first());
        } catch (\Exception $e) {
            toast()->error('PDF generation failed. Please try again.');
            \Log::error('PDF generation failed', [
                'invoice_id' => $this->invoice->id,
                'error' => $e->getMessage(),
            ]);
        } finally {
            $this->generatingPdf = false;
        }
    }

    /**
     * Download the latest PDF
     */
    public function downloadPdf(): void
    {
        $this->authorize('view', $this->invoice);

        if (!$this->latestPdf) {
            toast()->error('No PDF available for download.');
            return;
        }

        // Redirect to download URL
        $this->redirectRoute('invoices.pdf.download', [
            'invoice' => $this->invoice->id,
        ]);
    }

    public function render()
    {
        return view('livewire.invoices.show');
    }
}
