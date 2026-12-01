<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

/**
 * The workspace's customer record was deleted at the gateway, taking its
 * subscriptions with it.
 */
final readonly class CustomerDeleted implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public string $customerId,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
