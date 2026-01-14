<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Shared\Enums\InvoiceStatus;

class InvoiceTotalsService
{
    /**
     * Recalculate and update invoice totals based on line items.
     */
    public function recalculate(Invoice $invoice): void
    {
        // Recalculate each line item first
        foreach ($invoice->items as $item) {
            $item->calculateTotals();
            $item->saveQuietly(); // Save without triggering observers
        }

        // Calculate invoice totals
        $subtotal = $invoice->items->sum('line_subtotal');
        $taxTotal = $invoice->items->sum('line_tax');
        $total = $invoice->items->sum('line_total');

        // Update invoice totals
        $invoice->subtotal = $subtotal;
        $invoice->tax_total = $taxTotal;
        $invoice->total = $total;

        // Update balance_due based on status
        if ($invoice->status === InvoiceStatus::PAID || $invoice->status === InvoiceStatus::VOID) {
            $invoice->balance_due = 0;
        } else {
            $invoice->balance_due = $total;
        }

        // Save without triggering observers to avoid recursion
        $invoice->saveQuietly();
    }
}
