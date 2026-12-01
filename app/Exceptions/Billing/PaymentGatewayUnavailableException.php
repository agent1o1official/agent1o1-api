<?php

namespace App\Exceptions\Billing;

use App\Enums\Billing\PaymentGateway;
use RuntimeException;

/**
 * The customer asked for a specific gateway that is switched off or not
 * configured, while at least one other gateway is available. Mapped to 422
 * with the reason `gateway_unavailable`.
 */
class PaymentGatewayUnavailableException extends RuntimeException
{
    public const REASON = 'gateway_unavailable';

    public function __construct(public readonly PaymentGateway $gateway)
    {
        parent::__construct("{$gateway->label()} is not available for new payments right now.");
    }
}
