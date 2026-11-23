<?php

namespace App\Notifications\Billing;

use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;
use Carbon\CarbonInterface;

/**
 * Sent once, a few days before a canceled subscription, or plan time granted
 * to a workspace, runs out. `billing:notify-subscription-ending` is the only
 * caller and stamps the row it read right after.
 */
class SubscriptionEndingNotification extends AppNotification
{
    public function __construct(Workspace $workspace, ?string $planName, CarbonInterface $endsAt)
    {
        $plan = $planName ?? 'plan';

        parent::__construct(
            workspace: $workspace,
            type: NotificationType::SubscriptionEnding,
            title: "Your {$plan} plan for {$workspace->name} ends soon",
            body: "Your {$plan} plan ends on {$endsAt->toFormattedDateString()}. After that the workspace moves to the free plan. Resubscribe to keep your limits.",
            data: [
                'workspace_id' => $workspace->id,
                'plan' => $planName,
                'ends_at' => $endsAt->toIso8601String(),
            ],
        );
    }
}
