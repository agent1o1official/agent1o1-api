<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;

/**
 * A one-off purchase (credit pack, lifetime plan) has been paid for.
 */
final readonly class OneTimePaymentSucceeded implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public OneTimePurchase $purchase,
        public string $purchaseId,
        public ?string $paymentReference,
        public ?string $checkoutReference,
        /** Collected, net of tax, in the currency's minor unit. */
        public int $amountCents,
        public string $currency,
        public ?string $customerId = null,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
