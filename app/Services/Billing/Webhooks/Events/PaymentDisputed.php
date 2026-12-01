<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

/**
 * The customer's bank opened a dispute. The gateway pulls the funds at once,
 * so whatever the payment bought is withdrawn now, not on resolution.
 */
final readonly class PaymentDisputed implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public string $paymentReference,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
