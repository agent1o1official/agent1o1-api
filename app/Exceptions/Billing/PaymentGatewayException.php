<?php

namespace App\Exceptions\Billing;

use App\Enums\Billing\PaymentGateway;
use RuntimeException;
use Throwable;

/**
 * A gateway's API rejected a call or could not be reached. Mapped to 502:
 * the request was fine, the processor behind it was not. The gateway's own
 * message is kept so support can tell a declined card from an outage.
 */
class PaymentGatewayException extends RuntimeException
{
    public function __construct(
        public readonly PaymentGateway $gateway,
        string $message,
        public readonly ?int $gatewayStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
