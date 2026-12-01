<?php

namespace App\Services\SuperAdmin\Billing;

use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * Fetches a Stripe event by id. Kept apart so tests can swap it for a fake
 * and never reach Stripe.
 */
class StripeEvents
{
    public function __construct(private readonly StripeClient $stripe) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ApiErrorException
     */
    public function retrieve(string $eventId): array
    {
        return $this->stripe->events->retrieve($eventId)->toArray();
    }
}
