<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

/**
 * The subscription is over for good: canceled by the customer, or given up
 * on by the gateway after failed payments.
 */
final readonly class SubscriptionEnded implements BillingEvent
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public PaymentGateway $gateway,
        public array $attributes,
        public ?string $workspaceId = null,
    ) {}

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
    }

    public function gatewayId(): string
    {
        return (string) $this->attributes['gateway_id'];
    }

    public function customerId(): ?string
    {
        return $this->attributes['gateway_customer_id'] ?? null;
    }
}
