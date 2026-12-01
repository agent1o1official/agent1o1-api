<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;
use App\Services\Billing\Gateways\Data\PaymentCard;

/**
 * A subscription was created or changed at the gateway. `$attributes` are
 * the local `Subscription` columns the gateway's mapper produced.
 */
final readonly class SubscriptionChanged implements BillingEvent
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public PaymentGateway $gateway,
        public array $attributes,
        /** The workspace our checkout stamped on it, when the gateway echoes it back. */
        public ?string $workspaceId = null,
        /** The card behind it, when a trial starts and the gateway can tell. */
        public ?PaymentCard $card = null,
        /** The gateway reported this as a brand-new subscription. */
        public bool $isNew = false,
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
