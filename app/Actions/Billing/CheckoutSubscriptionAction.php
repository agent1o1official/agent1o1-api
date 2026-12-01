<?php

namespace App\Actions\Billing;

use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Plan;
use App\Models\Billing\PricingCoupon;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\BillingUrls;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\SubscriptionCheckout;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Billing\Policies\TrialCreditPolicy;
use App\Services\Referrals\ReferralTrialBonus;

class CheckoutSubscriptionAction
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly ReferralTrialBonus $referralTrialBonus,
        private readonly TrialCreditPolicy $trials,
        private readonly BillingUrls $urls,
    ) {}

    /**
     * Starts a checkout for a workspace with no live subscription, or swaps
     * the live one's plan in place and returns null.
     *
     * A swap always stays on the gateway that already bills the workspace:
     * moving a subscriber between gateways would mean two live mandates on
     * one customer, so asking for another gateway is refused until the
     * current subscription is canceled.
     *
     * Recurring intervals only. `Lifetime` is a one-off purchase with no
     * subscription behind it, so it goes through `CheckoutLifetimePlanAction`.
     */
    public function execute(
        Workspace $workspace,
        Plan $plan,
        BillingInterval $interval,
        ?User $buyer = null,
        bool $returnToOnboarding = false,
        ?PaymentGateway $gateway = null,
    ): ?CheckoutSession {
        abort_if(
            ! $interval->isRecurring(),
            422,
            "Interval [{$interval->value}] is not a recurring subscription.",
        );

        $current = $workspace->subscription();

        if ($current !== null && $current->isLive() && $current->status !== SubscriptionStatus::Incomplete) {
            $this->swap($current, $plan, $interval, $gateway);

            return null;
        }

        $gateway = $this->pickGateway($plan, $interval, $gateway);

        return $this->gateways->driver($gateway)->checkoutSubscription(new SubscriptionCheckout(
            workspace: $workspace,
            plan: $plan,
            interval: $interval,
            buyer: $buyer,
            trialDays: $this->trialDays($workspace, $plan, $buyer),
            successUrl: $this->urls->subscriptionSuccess($workspace, $returnToOnboarding),
            cancelUrl: $this->urls->subscriptionCancel($workspace, $returnToOnboarding),
            // Show the promo-code field only once an admin has created a code.
            allowPromotionCodes: PricingCoupon::query()->where('is_active', true)->exists(),
        ));
    }

    /**
     * Guarded here rather than only in the controller, so a swap can't move
     * an existing subscription onto a withdrawn interval or a gateway that
     * has been switched off.
     */
    private function swap(Subscription $subscription, Plan $plan, BillingInterval $interval, ?PaymentGateway $requested): void
    {
        abort_if(
            $requested !== null && $requested !== $subscription->gateway,
            422,
            "This workspace's subscription is billed through {$subscription->gateway->label()}. Change plans there, or cancel it before switching payment method.",
        );

        $this->gateways->ensureAcceptsPayments($subscription->gateway);

        $unavailable = $plan->unavailableReasonFor($interval, $subscription->gateway);

        abort_if($unavailable !== null, 422, $unavailable);

        $this->gateways->forSubscription($subscription)->swap($subscription, $plan, $interval);
    }

    /**
     * The gateway asked for, or, when none was, the default one; failing
     * that, any available gateway that has a price for this plan and
     * interval, so a price configured on only one gateway is still sellable.
     */
    private function pickGateway(Plan $plan, BillingInterval $interval, ?PaymentGateway $requested): PaymentGateway
    {
        $resolved = $this->gateways->resolveForPurchase($requested);

        if ($requested === null && ! $plan->isSoldOn($interval, $resolved)) {
            foreach ($this->gateways->available() as $candidate) {
                if ($plan->isSoldOn($interval, $candidate)) {
                    return $candidate;
                }
            }
        }

        // Covers an inactive plan, an interval withdrawn estate-wide, one
        // this plan doesn't sell, and a missing gateway price.
        $unavailable = $plan->unavailableReasonFor($interval, $resolved);

        abort_if($unavailable !== null, 422, $unavailable);

        return $resolved;
    }

    /**
     * Referral `trial_extension` rewards lengthen the plan's own trial, or
     * grant one on a plan that has none. One trial per workspace, person and
     * mailbox: a repeat checkout pays from day one. The card is checked once
     * the gateway reports it.
     */
    private function trialDays(Workspace $workspace, Plan $plan, ?User $buyer): int
    {
        if ($this->trials->trialDeniedReason($workspace, $buyer) !== null) {
            return 0;
        }

        return $plan->trial_days + $this->referralTrialBonus->daysFor($workspace);
    }
}
