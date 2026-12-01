<?php

namespace App\Services\Billing;

use App\Models\Workspaces\Workspace;

/**
 * Where the frontend sends a customer back after paying, or after giving up
 * on paying. Hosted checkout pages (Stripe) redirect to these; Razorpay's
 * modal never leaves the page, but the frontend uses the same query flags so
 * both gateways land on one code path.
 */
class BillingUrls
{
    /**
     * @param  array<string, string>  $query
     */
    public function billing(Workspace $workspace, array $query = []): string
    {
        return $this->frontend("/workspaces/{$workspace->slug}/billing", $query);
    }

    public function subscriptionSuccess(Workspace $workspace, bool $onboarding = false): string
    {
        return $onboarding
            ? $this->frontend('/onboarding', ['step' => 'choose_plan', 'checkout' => 'success'])
            : $this->billing($workspace, ['checkout' => 'success']);
    }

    public function subscriptionCancel(Workspace $workspace, bool $onboarding = false): string
    {
        return $onboarding
            ? $this->frontend('/onboarding', ['step' => 'choose_plan', 'checkout' => 'cancel'])
            : $this->billing($workspace, ['checkout' => 'cancel']);
    }

    public function packSuccess(Workspace $workspace): string
    {
        return $this->billing($workspace, ['pack_checkout' => 'success']);
    }

    public function packCancel(Workspace $workspace): string
    {
        return $this->billing($workspace, ['pack_checkout' => 'cancel']);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function frontend(string $path, array $query = []): string
    {
        $url = rtrim((string) config('app.frontend_url'), '/').$path;

        return $query === [] ? $url : $url.'?'.http_build_query($query);
    }
}
