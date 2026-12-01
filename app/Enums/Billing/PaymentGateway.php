<?php

namespace App\Enums\Billing;

/**
 * The payment processors a workspace can pay through. Every billing record
 * (customer, subscription, one-off purchase, webhook event) carries one of
 * these, so the rest of the app never has to guess who holds the money.
 *
 * Whether a gateway can take *new* payments is a separate question answered
 * by `GatewayManager`: a disabled gateway still serves the subscriptions and
 * webhooks of customers who already pay through it.
 */
enum PaymentGateway: string
{
    case Stripe = 'stripe';
    case Razorpay = 'razorpay';

    public function label(): string
    {
        return match ($this) {
            self::Stripe => 'Stripe',
            self::Razorpay => 'Razorpay',
        };
    }

    /**
     * What a customer is choosing when they pick this gateway: phrased by
     * payment method rather than by processor, since that is what matters
     * to the person paying.
     */
    public function paymentMethodsLabel(): string
    {
        return match ($this) {
            self::Stripe => 'Cards, Apple Pay and Google Pay',
            self::Razorpay => 'Cards, UPI, netbanking and wallets',
        };
    }

    /**
     * How the frontend completes a checkout on this gateway: a full-page
     * redirect to a hosted page, or Razorpay's embedded checkout modal.
     */
    public function checkoutFlow(): string
    {
        return match ($this) {
            self::Stripe => 'redirect',
            self::Razorpay => 'modal',
        };
    }
}
