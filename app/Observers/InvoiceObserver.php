<?php

namespace App\Observers;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Services\InvoiceActivityProperties;
use App\Domain\Shared\Models\Activity;

class InvoiceObserver
{
    /**
     * Handle the Invoice "created" event.
     */
    public function created(Invoice $invoice): void
    {
        Activity::create([
            'type' => 'created',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
            'causer_id' => auth()->id(),
            'description' => 'Invoice created',
            'properties' => InvoiceActivityProperties::created($invoice),
        ]);
    }

    /**
     * Handle the Invoice "updating" event.
     */
    public function updating(Invoice $invoice): void
    {
        // Prevent editing non-draft invoices
        // Allow the original invoice to be in draft status for state transitions
        $originalStatus = $invoice->getOriginal('status');

        // If original was not draft, restrict what can be changed
        if ($invoice->isDirty() && $originalStatus !== \App\Domain\Shared\Enums\InvoiceStatus::DRAFT && $originalStatus !== 'draft') {
            $allowedFields = ['status', 'balance_due', 'updated_by', 'updated_at'];
            $dirtyFields = array_keys($invoice->getDirty());
            $illegalChanges = array_diff($dirtyFields, $allowedFields);

            if (! empty($illegalChanges)) {
                throw new \RuntimeException('Cannot edit non-draft invoice. Only status and balance_due can be updated.');
            }
        }
    }

    /**
     * Handle the Invoice "updated" event.
     */
    public function updated(Invoice $invoice): void
    {
        // Only log non-transition updates here (transitions are logged by InvoiceStateService)
        // Skip if status changed (handled by state service) or if only updated_by/updated_at changed
        $changes = $invoice->getChanges();
        $ignoredFields = ['updated_by', 'updated_at'];
        $significantChanges = array_diff_key($changes, array_flip($ignoredFields));

        if (! empty($significantChanges) && ! array_key_exists('status', $significantChanges)) {
            Activity::create([
                'type' => 'updated',
                'subject_type' => Invoice::class,
                'subject_id' => $invoice->id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice updated',
                'properties' => InvoiceActivityProperties::updated($invoice, $significantChanges),
            ]);
        }
    }

    /**
     * Handle the Invoice "deleted" event.
     */
    public function deleted(Invoice $invoice): void
    {
        Activity::create([
            'type' => 'deleted',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
            'causer_id' => auth()->id(),
            'description' => 'Invoice deleted',
            'properties' => InvoiceActivityProperties::deleted($invoice),
        ]);
    }
}
