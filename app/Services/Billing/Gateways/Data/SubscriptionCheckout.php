<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\BillingInterval;
use App\Models\Billing\Plan;
use App\Models\User;
use App\Models\Workspaces\Workspace;

/**
 * Everything a gateway needs to start a new recurring subscription.
 */
final readonly class SubscriptionCheckout
{
    public function __construct(
        public Workspace $workspace,
        public Plan $plan,
        public BillingInterval $interval,
        public ?User $buyer,
        public int $trialDays,
        public string $successUrl,
        public string $cancelUrl,
        public bool $allowPromotionCodes,
    ) {}
}
