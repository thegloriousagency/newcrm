<?php

namespace App\Observers;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;

class PaymentObserver
{
    public function created(Payment $payment): void
    {
        $amount = number_format((float) $payment->amount, 2);
        $method = $payment->payment_method ? str_replace('_', ' ', $payment->payment_method) : 'payment';

        Activity::create([
            'type' => 'payment_created',
            'subject_type' => Project::class,
            'subject_id' => $payment->project_id,
            'causer_id' => auth()->id(),
            'description' => "Payment of {$amount} received via {$method}",
            'properties' => [
                'payment_id' => $payment->id,
                'amount' => $payment->amount,
                'payment_date' => $payment->payment_date?->toDateString(),
                'payment_method' => $payment->payment_method,
            ],
        ]);
    }

    public function updated(Payment $payment): void
    {
        Activity::create([
            'type' => 'payment_updated',
            'subject_type' => Project::class,
            'subject_id' => $payment->project_id,
            'causer_id' => auth()->id(),
            'description' => 'Payment updated',
            'properties' => [
                'payment_id' => $payment->id,
                'old' => $payment->getOriginal(),
                'attributes' => $payment->getChanges(),
            ],
        ]);
    }

    public function deleted(Payment $payment): void
    {
        $amount = number_format((float) $payment->amount, 2);

        Activity::create([
            'type' => 'payment_deleted',
            'subject_type' => Project::class,
            'subject_id' => $payment->project_id,
            'causer_id' => auth()->id(),
            'description' => "Payment of {$amount} removed",
            'properties' => [
                'payment_id' => $payment->id,
                'amount' => $payment->amount,
                'payment_date' => $payment->payment_date?->toDateString(),
                'payment_method' => $payment->payment_method,
            ],
        ]);
    }
}
