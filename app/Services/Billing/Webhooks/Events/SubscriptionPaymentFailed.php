<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;
use Carbon\CarbonImmutable;

/**
 * A charge failed. Fired for every attempt, retries included.
 */
final readonly class SubscriptionPaymentFailed implements BillingEvent
{
    public function __construct(
        public PaymentGateway $gateway,
        public ?string $subscriptionId,
        public ?string $customerId,
        public ?string $invoiceId,
        /** How many attempts have failed so far; null when the gateway doesn't say. */
        public ?int $attempts,
        public ?CarbonImmutable $nextAttemptAt,
        public ?string $workspaceId = null,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
