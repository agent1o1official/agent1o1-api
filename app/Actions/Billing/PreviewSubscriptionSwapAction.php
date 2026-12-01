<?php

namespace App\Actions\Billing;

use App\Enums\Billing\BillingInterval;
use App\Models\Billing\Plan;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\Data\InvoiceData;
use App\Services\Billing\Gateways\GatewayManager;


class PreviewSubscriptionSwapAction
{
    public function __construct(private readonly GatewayManager $gateways) {}

    /**
     * The prorated invoice a swap onto `$plan`/`$interval` would produce,
     * without charging anything: the gateway's own preview, not a local
     * estimate. Null when there is nothing to swap (no live subscription,
     * which is `CheckoutSubscriptionAction`'s job instead) or when the
     * gateway cannot preview one (Razorpay).
     *
     * Guarded the same way as the swap itself, so a plan or interval that
     * checkout would refuse can't be previewed either.
     */
    public function execute(Workspace $workspace, Plan $plan, BillingInterval $interval): ?InvoiceData
    {
        abort_if(
            ! $interval->isRecurring(),
            422,
            "Interval [{$interval->value}] is not a recurring subscription.",
        );

        $subscription = $workspace->subscription();

        $unavailable = $plan->unavailableReasonFor($interval, $subscription?->gateway);

        abort_if($unavailable !== null, 422, $unavailable);

        if ($subscription === null || ! $subscription->isLive()) {
            return null;
        }

        return $this->gateways->forSubscription($subscription)->previewSwap($subscription, $plan, $interval);
    }
}
