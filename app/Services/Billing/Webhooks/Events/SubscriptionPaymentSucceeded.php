<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

/**
 * A subscription charge was collected: the first one, or a renewal.
 */
final readonly class SubscriptionPaymentSucceeded implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public ?string $subscriptionId,
        public ?string $customerId,
        /** The gateway's invoice id, or its payment id where it issues none. */
        public string $reference,
        public ?string $paymentReference,
        /** Collected, net of tax, in the currency's minor unit. */
        public int $amountCents,
        public string $currency,
        /** A routine cycle charge, as opposed to the first one at checkout. */
        public bool $isRenewal,
        /** The gateway price or plan billed, to attribute the payment to a plan. */
        public ?string $priceReference = null,
        public ?string $workspaceId = null,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
