<?php

namespace App\Services\Billing\Gateways\Stripe;

use App\Services\Billing\Gateways\Data\PaymentCard;
use Stripe\StripeClient;
use Throwable;

/**
 * Reads the card behind a Stripe subscription: its fingerprint (the same
 * for the same card number across customers) and its funding type
 * (`credit`, `debit`, `prepaid`). Returns an unknown card rather than
 * failing when Stripe cannot be reached, so a webhook never fails on it.
 */
class StripeCardLookup
{
    public function __construct(private readonly StripeClient $stripe) {}

    /**
     * @param  array<string, mixed>  $subscription  The Stripe subscription object.
     */
    public function forSubscription(array $subscription): PaymentCard
    {
        $paymentMethod = $subscription['default_payment_method'] ?? null;

        if (is_array($paymentMethod)) {
            return $this->fromPaymentMethod($paymentMethod);
        }

        if (! is_string($paymentMethod) || $paymentMethod === '') {
            return PaymentCard::unknown();
        }

        try {
            return $this->fromPaymentMethod($this->stripe->paymentMethods->retrieve($paymentMethod)->toArray());
        } catch (Throwable $exception) {
            report($exception);

            return PaymentCard::unknown();
        }
    }

    /**
     * @param  array<string, mixed>  $paymentMethod
     */
    private function fromPaymentMethod(array $paymentMethod): PaymentCard
    {
        return new PaymentCard(
            fingerprint: $paymentMethod['card']['fingerprint'] ?? null,
            funding: $paymentMethod['card']['funding'] ?? null,
        );
    }
}
