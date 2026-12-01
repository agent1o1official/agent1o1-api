<?php

namespace App\Notifications\Billing;

use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;

/**
 * Sent when a workspace subscribes to a plan or buys one outright. The
 * `$reference` (a gateway subscription id or a plan grant id) makes it
 * idempotent: gateways retry their webhooks, a purchase is announced once.
 */
class PlanPurchasedNotification extends AppNotification
{
    public function __construct(Workspace $workspace, ?string $planName, string $reference)
    {
        $plan = $planName ?? 'new';

        parent::__construct(
            workspace: $workspace,
            type: NotificationType::PlanPurchased,
            title: "{$workspace->name} is now on the {$plan} plan",
            body: "Thanks for subscribing. Your {$plan} plan is active and its limits and credits are available now.",
            data: [
                'workspace_id' => $workspace->id,
                'plan' => $planName,
                'reference' => $reference,
            ],
        );
    }

    public function idempotencyKey(): ?string
    {
        return 'plan-purchased:'.$this->data['reference'];
    }
}
