<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;

class InvoiceActivityProperties
{
    /**
     * Get base properties that should be included in all invoice-related activities.
     */
    public static function base(Invoice $invoice): array
    {
        return [
            'invoice_id' => $invoice->id,
            'project_id' => $invoice->project_id,
            'client_id' => $invoice->client_id,
            'billing_profile_id' => $invoice->billing_profile_id,
            'number' => $invoice->number,
            'currency' => $invoice->currency,
            'subtotal' => (string) $invoice->subtotal,
            'tax_total' => (string) $invoice->tax_total,
            'total' => (string) $invoice->total,
            'balance_due' => (string) $invoice->balance_due,
            'status' => $invoice->status->value,
        ];
    }

    /**
     * Get properties for state transition events (issue, void, mark_paid).
     */
    public static function transition(Invoice $invoice, string $previousStatus, string $newStatus, string $action): array
    {
        return array_merge(self::base($invoice), [
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'action' => $action,
        ]);
    }

    /**
     * Get properties for invoice item events (item added, updated, deleted).
     */
    public static function item(Invoice $invoice, InvoiceItem $item, string $action): array
    {
        return array_merge(self::base($invoice), [
            'action' => $action,
            'invoice_item_id' => $item->id,
            'item_description' => $item->description,
            'item_quantity' => (string) $item->quantity,
            'item_unit_price' => (string) $item->unit_price,
            'item_tax_rate' => $item->tax_rate ? (string) $item->tax_rate : null,
            'item_line_subtotal' => (string) $item->line_subtotal,
            'item_line_tax' => (string) $item->line_tax,
            'item_line_total' => (string) $item->line_total,
        ]);
    }

    /**
     * Get properties for invoice created event.
     */
    public static function created(Invoice $invoice): array
    {
        return array_merge(self::base($invoice), [
            'action' => 'created',
        ]);
    }

    /**
     * Get properties for invoice updated event (non-status changes).
     */
    public static function updated(Invoice $invoice, array $changes = []): array
    {
        return array_merge(self::base($invoice), [
            'action' => 'updated',
            'changed_fields' => array_keys($changes),
        ]);
    }

    /**
     * Get properties for invoice deleted event.
     */
    public static function deleted(Invoice $invoice): array
    {
        return array_merge(self::base($invoice), [
            'action' => 'deleted',
        ]);
    }
}
