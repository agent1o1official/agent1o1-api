<?php

namespace App\Services\Billing\Webhooks\Events;

use App\Enums\Billing\PaymentGateway;

/**
 * Something a payment gateway told us happened, translated out of the
 * gateway's own vocabulary. Gateway webhook handlers produce these;
 * `BillingEventProcessor` is the only thing that acts on them, so the
 * business rules for a renewal or a refund are written once for every gateway.
 */
interface BillingEvent
{
    public function gateway(): PaymentGateway;
}
