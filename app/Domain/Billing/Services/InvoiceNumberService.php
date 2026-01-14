<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\BillingProfile;
use App\Domain\Billing\Models\InvoiceSequence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    /**
     * Reserve and return a unique invoice number for the given billing profile.
     * This method is concurrency-safe using row-level locks.
     */
    public function reserveNumber(BillingProfile $profile, ?Carbon $issueDate = null): string
    {
        return DB::transaction(function () use ($profile, $issueDate) {
            // Fetch or create the sequence record with a lock
            $sequence = InvoiceSequence::lockForUpdate()
                ->where('billing_profile_id', $profile->id)
                ->first();

            if (! $sequence) {
                // Create new sequence for this billing profile
                $sequence = InvoiceSequence::create([
                    'billing_profile_id' => $profile->id,
                    'prefix' => null,
                    'next_number' => 1,
                    'padding' => 5,
                ]);

                // Re-lock the newly created row
                $sequence = InvoiceSequence::lockForUpdate()
                    ->where('id', $sequence->id)
                    ->first();
            }

            // Get current number and increment
            $currentNumber = $sequence->next_number;
            $sequence->next_number = $currentNumber + 1;
            $sequence->save();

            // Format the invoice number
            $year = $issueDate ? $issueDate->format('Y') : now()->format('Y');
            $prefix = $sequence->prefix ? $sequence->prefix . '-' : '';
            $paddedNumber = str_pad($currentNumber, $sequence->padding, '0', STR_PAD_LEFT);

            return "{$prefix}{$year}-{$paddedNumber}";
        });
    }
}
