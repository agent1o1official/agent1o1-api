<?php

namespace App\Services\Billing\Webhooks\Contracts;

use App\Enums\Billing\PaymentGateway;
use App\Services\Billing\Webhooks\Events\BillingEvent;
use App\Services\Billing\Webhooks\WebhookDelivery;
use Illuminate\Http\Request;

/**
 * Reads one gateway's webhooks: checks they really came from the gateway,
 * and translates each into the billing events it implies. Handlers decide
 * nothing; `BillingEventProcessor` acts on what they return.
 */
interface WebhookHandler
{
    public function gateway(): PaymentGateway;

    /**
     * Whether a signing secret is configured. Without one the endpoint
     * refuses every delivery outside tests and local development, since an
     * unsigned endpoint would let anyone forge a paid checkout.
     */
    public function isConfigured(): bool;

    public function hasValidSignature(Request $request): bool;

    /**
     * Null for a body that isn't a recognisable event (no id).
     */
    public function delivery(Request $request): ?WebhookDelivery;

    /**
     * @param  array<string, mixed>  $payload
     * @return list<BillingEvent>
     */
    public function events(array $payload): array;
}
