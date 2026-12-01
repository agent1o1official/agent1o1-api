<?php

namespace App\Exceptions\Billing;

use RuntimeException;

/**
 * No payment gateway can take a new payment right now: every gateway is
 * switched off or missing its keys. Mapped to 503 with the reason
 * `payments_unavailable` in `bootstrap/app.php`, which the frontend reads to
 * show "purchases are temporarily unavailable" instead of an error.
 *
 * Only ever thrown when starting a *new* purchase. Existing subscriptions
 * keep being served by their gateway regardless.
 */
class PaymentsUnavailableException extends RuntimeException
{
    public const REASON = 'payments_unavailable';

    public function __construct(string $message = 'Payments are temporarily unavailable. Please try again later.')
    {
        parent::__construct($message);
    }
}
