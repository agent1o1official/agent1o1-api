<?php

namespace App\Actions\Billing;

use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\GatewayManager;

class ResumeSubscriptionAction
{
    public function __construct(private readonly GatewayManager $gateways) {}

    /**
     * Undoes a cancellation scheduled for the end of the paid period. Not
     * every gateway can (Razorpay cannot); the subscription resource says
     * which, so the frontend only offers it where it works.
     */
    public function execute(Workspace $workspace): Subscription
    {
        $subscription = $workspace->subscription();

        abort_if($subscription === null, 404, 'Workspace has no subscription to resume.');
        abort_unless($subscription->onGracePeriod(), 422, 'Subscription is not on its grace period.');

        return $this->gateways->forSubscription($subscription)->resume($subscription);
    }
}
