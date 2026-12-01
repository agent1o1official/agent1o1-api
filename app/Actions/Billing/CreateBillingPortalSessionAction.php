<?php

namespace App\Actions\Billing;

use App\Exceptions\BillingAccountNotFoundException;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\BillingUrls;
use App\Services\Billing\Gateways\GatewayManager;

/**
 * Opens the gateway's hosted billing portal, where a customer manages the
 * things this API deliberately doesn't reimplement: payment methods, invoice
 * history and receipts. The gateway owns those screens and keeps them
 * PCI-compliant; rebuilding card entry here would only add risk.
 *
 * Only gateways with a portal can do this (Stripe, not Razorpay); the
 * subscription resource advertises it so the frontend hides the button
 * elsewhere.
 */
class CreateBillingPortalSessionAction
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly BillingUrls $urls,
    ) {}

    /**
     * @throws BillingAccountNotFoundException
     */
    public function execute(Workspace $workspace): string
    {
        $gateway = $workspace->billingGateway();

        // A Free workspace that never reached checkout is an ordinary state,
        // not a fault: there is simply no billing relationship to manage.
        if ($gateway === null || ! $workspace->hasBillingCustomer($gateway)) {
            throw new BillingAccountNotFoundException;
        }

        return $this->gateways->driver($gateway)->billingPortalUrl($workspace, $this->urls->billing($workspace));
    }
}
