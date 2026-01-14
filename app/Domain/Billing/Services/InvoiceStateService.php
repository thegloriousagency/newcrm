<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Shared\Enums\InvoiceStatus;
use App\Domain\Shared\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceStateService
{
    public function __construct(
        protected InvoiceNumberService $numberService,
        protected InvoiceTotalsService $totalsService
    ) {
    }

    /**
     * Issue a draft invoice - assigns number, sets status to issued, locks from edits.
     */
    public function issue(Invoice $invoice, array $overrides = []): Invoice
    {
        return DB::transaction(function () use ($invoice, $overrides) {
            // Validate state
            if (! $invoice->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => ['Invoice must be in draft status to be issued.'],
                ]);
            }

            // Require billing profile
            if (! $invoice->billing_profile_id) {
                throw ValidationException::withMessages([
                    'billing_profile_id' => ['Billing profile is required to issue an invoice.'],
                ]);
            }

            // Require at least one item
            if ($invoice->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'items' => ['Invoice must have at least one line item to be issued.'],
                ]);
            }

            $previousStatus = $invoice->status->value;

            // Set issue date if not provided
            if (! $invoice->issue_date) {
                $invoice->issue_date = $overrides['issue_date'] ?? now();
            }

            // Optionally set due date
            if (! $invoice->due_date && isset($overrides['due_date'])) {
                $invoice->due_date = $overrides['due_date'];
            }

            // Set currency from billing profile if not set
            if (! $invoice->currency) {
                $invoice->currency = $invoice->billingProfile->default_currency;
            }

            // Recalculate totals to ensure they're current
            $this->totalsService->recalculate($invoice);

            // Refresh to get updated totals
            $invoice->refresh();

            // Assign invoice number if not already assigned
            // If draft invoice already has a number, we can use it for the issued invoice
            if (! $invoice->number) {
                $invoice->number = $this->numberService->reserveNumber(
                    $invoice->billingProfile,
                    $invoice->issue_date
                );
            }

            // Set status to issued
            $invoice->status = InvoiceStatus::ISSUED;

            // Set balance_due to total
            $invoice->balance_due = $invoice->total;

            // Save the invoice
            $invoice->save();

            // Log activity
            Activity::create([
                'type' => 'issued',
                'subject_type' => Invoice::class,
                'subject_id' => $invoice->id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice issued',
                'properties' => InvoiceActivityProperties::transition(
                    $invoice,
                    $previousStatus,
                    $invoice->status->value,
                    'issued'
                ),
            ]);

            return $invoice->fresh();
        });
    }

    /**
     * Void an invoice - sets status to void and balance_due to 0.
     */
    public function void(Invoice $invoice, array $overrides = []): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            // Validate state - can void draft or issued
            if ($invoice->isPaid() || $invoice->isVoid()) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot void an invoice that is already paid or voided.'],
                ]);
            }

            $previousStatus = $invoice->status->value;

            // Set status to void
            $invoice->status = InvoiceStatus::VOID;

            // Set balance_due to 0
            $invoice->balance_due = 0;

            // Save the invoice
            $invoice->save();

            // Log activity
            Activity::create([
                'type' => 'voided',
                'subject_type' => Invoice::class,
                'subject_id' => $invoice->id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice voided',
                'properties' => InvoiceActivityProperties::transition(
                    $invoice,
                    $previousStatus,
                    $invoice->status->value,
                    'voided'
                ),
            ]);

            return $invoice->fresh();
        });
    }

    /**
     * Mark an invoice as paid - sets status to paid and balance_due to 0.
     */
    public function markPaid(Invoice $invoice, array $overrides = []): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            // Validate state - can only mark paid if issued
            if (! $invoice->isIssued()) {
                throw ValidationException::withMessages([
                    'status' => ['Invoice must be issued to be marked as paid.'],
                ]);
            }

            $previousStatus = $invoice->status->value;

            // Set status to paid
            $invoice->status = InvoiceStatus::PAID;

            // Set balance_due to 0
            $invoice->balance_due = 0;

            // Save the invoice
            $invoice->save();

            // Log activity
            Activity::create([
                'type' => 'paid',
                'subject_type' => Invoice::class,
                'subject_id' => $invoice->id,
                'causer_id' => auth()->id(),
                'description' => 'Invoice marked as paid',
                'properties' => InvoiceActivityProperties::transition(
                    $invoice,
                    $previousStatus,
                    $invoice->status->value,
                    'paid'
                ),
            ]);

            return $invoice->fresh();
        });
    }
}
