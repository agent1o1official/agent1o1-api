<?php

namespace App\Actions\Billing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\PlanGrantSource;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\PricingCoupon;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\BillingUrls;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\OneTimeCheckout;
use App\Services\Billing\Gateways\GatewayManager;

/**
 * Buys a plan outright. A lifetime plan is not a subscription: it is a
 * single payment, so nothing lands in `subscriptions`. Entitlement instead
 * comes from the `PlanGrant` this records: `Pending` until the gateway
 * reports the payment (Stripe's `checkout.session.completed`, Razorpay's
 * `order.paid`), then flipped `Active` by `ActivatePlanGrantAction`.
 *
 * On Stripe it is priced off the plan's one-time Stripe price, so lifetime
 * revenue reports against the same Stripe product as the plan's recurring
 * prices, and Stripe issues an invoice for it. On Razorpay it is an order
 * for `price_lifetime`.
 */
class CheckoutLifetimePlanAction
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly BillingUrls $urls,
    ) {}

    /**
     * @return array{grant: PlanGrant, checkout: CheckoutSession}
     */
    public function execute(Workspace $workspace, Plan $plan, User $purchaser, ?PaymentGateway $gateway = null): array
    {
        $gateway = $this->gateways->resolveForPurchase($gateway);

        if (! $plan->isSoldOn(BillingInterval::Lifetime, $gateway)) {
            $gateway = collect($this->gateways->available())
                ->first(fn (PaymentGateway $candidate): bool => $plan->isSoldOn(BillingInterval::Lifetime, $candidate)) ?? $gateway;
        }

        $unavailable = $plan->unavailableReasonFor(BillingInterval::Lifetime, $gateway);

        abort_if($unavailable !== null, 422, $unavailable);

        abort_if(
            $workspace->planGrants()->active()->where('plan_id', $plan->id)->exists(),
            422,
            "Workspace already holds a lifetime grant for plan [{$plan->slug}].",
        );

        $grant = $workspace->planGrants()->create([
            'plan_id' => $plan->id,
            'purchased_by' => $purchaser->id,
            'source' => PlanGrantSource::LifetimePurchase,
            'price_cents' => $plan->price_lifetime,
            'currency' => (string) config('payments.currency'),
            'gateway' => $gateway,
        ]);

        $checkout = $this->gateways->driver($gateway)->checkoutOneTime(new OneTimeCheckout(
            workspace: $workspace,
            purchase: OneTimePurchase::PlanGrant,
            purchaseId: $grant->id,
            description: "{$plan->name} (Lifetime)",
            amountCents: $plan->price_lifetime,
            buyer: $purchaser,
            successUrl: $this->urls->subscriptionSuccess($workspace),
            cancelUrl: $this->urls->subscriptionCancel($workspace),
            allowPromotionCodes: PricingCoupon::query()->where('is_active', true)->exists(),
            gatewayPriceId: $plan->gatewayPriceId($gateway, BillingInterval::Lifetime),
        ));

        $grant->update(['checkout_reference' => $checkout->reference]);

        return ['grant' => $grant, 'checkout' => $checkout];
    }
}
