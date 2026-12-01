<?php

namespace App\Services\Billing\Gateways\Data;

/**
 * The card behind a payment, as far as the gateway tells us. A null
 * fingerprint means the gateway does not expose one (Razorpay), so
 * card-based abuse checks fall back to the per-person ones.
 */
final readonly class PaymentCard
{
    public function __construct(
        public ?string $fingerprint,
        /** `credit`, `debit` or `prepaid`. */
        public ?string $funding,
    ) {}

    public static function unknown(): self
    {
        return new self(null, null);
    }
}
