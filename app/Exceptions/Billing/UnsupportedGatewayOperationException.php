<?php

namespace App\Exceptions\Billing;

use App\Enums\Billing\PaymentGateway;
use RuntimeException;

/**
 * The workspace's gateway cannot do what was asked (Razorpay has no billing
 * portal and cannot undo a scheduled cancellation, for example). Mapped to
 * 422 with the reason `unsupported_by_gateway`; the API also advertises
 * these capabilities so the frontend hides the action in the first place.
 */
class UnsupportedGatewayOperationException extends RuntimeException
{
    public const REASON = 'unsupported_by_gateway';

    public function __construct(public readonly PaymentGateway $gateway, string $operation)
    {
        parent::__construct("{$gateway->label()} does not support {$operation}.");
    }
}
