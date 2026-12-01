<?php

namespace App\Services\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\UnsupportedGatewayOperationException;
use App\Models\Billing\Subscription;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * Applies the cancellation flow's discount to a live Stripe subscription.
 * Razorpay has no equivalent, so `CancellationOffers` never offers it there.
 *
 * The coupon has no promotion code, so it can never be typed in at checkout:
 * it exists only to be attached here. Its id is derived from its terms, so a
 * change to the configured percent or length makes a new coupon and leaves
 * customers already holding the old one untouched.
 */
class RetentionDiscount
{
    public function __construct(private readonly StripeClient $stripe) {}

    public function apply(Subscription $subscription, int $percent, int $months): void
    {
        if ($subscription->gateway !== PaymentGateway::Stripe) {
            throw new UnsupportedGatewayOperationException($subscription->gateway, 'retention discounts');
        }

        $couponId = $this->ensureCoupon($percent, $months);

        // Stripe replaces the whole `discounts` list on update, so whatever
        // the customer already holds (a launch coupon, say) is sent back
        // alongside the new one rather than being swapped out for it.
        $discounts = [];

        foreach ($this->stripe->subscriptions->retrieve($subscription->gateway_id)->discounts ?? [] as $discount) {
            $discounts[] = ['discount' => is_string($discount) ? $discount : $discount->id];
        }

        $discounts[] = ['coupon' => $couponId];

        $this->stripe->subscriptions->update($subscription->gateway_id, ['discounts' => $discounts]);
    }

    private function ensureCoupon(int $percent, int $months): string
    {
        $couponId = "retention-{$percent}pct-{$months}mo";

        try {
            $this->stripe->coupons->retrieve($couponId);

            return $couponId;
        } catch (InvalidRequestException) {
            // Not created yet: fall through and create it.
        }

        try {
            $this->stripe->coupons->create([
                'id' => $couponId,
                'name' => "Stay with us: {$percent}% off for {$months} months",
                'percent_off' => $percent,
                'duration' => 'repeating',
                'duration_in_months' => $months,
            ]);
        } catch (InvalidRequestException $exception) {
            // Another request created it between the two calls.
            if ($exception->getStripeCode() !== 'resource_already_exists') {
                throw $exception;
            }
        }

        return $couponId;
    }
}
