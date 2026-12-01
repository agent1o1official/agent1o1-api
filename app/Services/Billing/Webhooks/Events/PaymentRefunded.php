<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

final readonly class PaymentRefunded implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public string $paymentReference,
        public bool $fullyRefunded,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
