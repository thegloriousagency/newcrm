<?php

namespace App\Observers;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Domain\Billing\Services\InvoiceActivityProperties;
use App\Domain\Billing\Services\InvoiceTotalsService;
use App\Domain\Shared\Models\Activity;

class InvoiceItemObserver
{
    public function __construct(protected InvoiceTotalsService $totalsService)
    {
    }

    /**
     * Handle the InvoiceItem "created" event.
     */
    public function created(InvoiceItem $invoiceItem): void
    {
        if ($invoiceItem->invoice) {
            Activity::create([
                'type' => 'item_added',
                'subject_type' => Invoice::class,
                'subject_id' => $invoiceItem->invoice_id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice item added',
                'properties' => InvoiceActivityProperties::item($invoiceItem->invoice, $invoiceItem, 'item_added'),
            ]);
        }
    }

    /**
     * Handle the InvoiceItem "updated" event.
     */
    public function updated(InvoiceItem $invoiceItem): void
    {
        if ($invoiceItem->invoice) {
            Activity::create([
                'type' => 'item_updated',
                'subject_type' => Invoice::class,
                'subject_id' => $invoiceItem->invoice_id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice item updated',
                'properties' => InvoiceActivityProperties::item($invoiceItem->invoice, $invoiceItem, 'item_updated'),
            ]);
        }
    }

    /**
     * Handle the InvoiceItem "saved" event.
     */
    public function saved(InvoiceItem $invoiceItem): void
    {
        // Recalculate invoice totals whenever an item is created or updated
        if ($invoiceItem->invoice) {
            $this->totalsService->recalculate($invoiceItem->invoice);
        }
    }

    /**
     * Handle the InvoiceItem "deleted" event.
     */
    public function deleted(InvoiceItem $invoiceItem): void
    {
        if ($invoiceItem->invoice) {
            Activity::create([
                'type' => 'item_deleted',
                'subject_type' => Invoice::class,
                'subject_id' => $invoiceItem->invoice_id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice item deleted',
                'properties' => InvoiceActivityProperties::item($invoiceItem->invoice, $invoiceItem, 'item_deleted'),
            ]);

            // Recalculate invoice totals when an item is deleted
            $this->totalsService->recalculate($invoiceItem->invoice);
        }
    }

    /**
     * Handle the InvoiceItem "restored" event.
     */
    public function restored(InvoiceItem $invoiceItem): void
    {
        // Recalculate invoice totals when an item is restored
        if ($invoiceItem->invoice) {
            $this->totalsService->recalculate($invoiceItem->invoice);
        }
    }
}
