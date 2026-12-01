<?php

namespace App\Services\Billing\Webhooks;

use App\Enums\Billing\PaymentGateway;

/**
 * One inbound webhook delivery, after its signature was checked: the
 * gateway's event id (for deduplication), its type and its decoded body.
 */
final readonly class WebhookDelivery
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public PaymentGateway $gateway,
        public string $eventId,
        public string $type,
        public array $payload,
    ) {}
}
