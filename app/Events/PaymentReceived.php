<?php

namespace App\Events;

use App\Domain\Project\Models\Payment;

class PaymentReceived extends WebhookEvent
{
    public function __construct(Payment $payment)
    {
        parent::__construct('payment.received', $payment);
    }
}
