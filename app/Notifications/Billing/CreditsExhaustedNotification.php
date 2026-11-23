<?php

namespace App\Notifications\Billing;

use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;
use App\Services\Billing\UpgradeSuggestion;

/**
 * The customer-facing sibling of `CreditGate`'s `usage.limit_exhausted`
 * admin alert: the workspace is actually being refused new work, so unlike
 * `CreditsLowNotification` this is the "you are blocked now" message.
 */
class CreditsExhaustedNotification extends AppNotification
{
    /**
     * @param  array<string, mixed>|null  $upgrade  the plan to offer, from `UpgradeSuggestion`
     */
    public function __construct(Workspace $workspace, ?array $upgrade = null)
    {
        parent::__construct(
            workspace: $workspace,
            type: NotificationType::CreditsExhausted,
            title: "{$workspace->name} is out of credits",
            body: 'New workflow runs and agent turns are being refused until the plan allowance resets or top-up credits are purchased.'.UpgradeSuggestion::sentence($upgrade),
            data: [
                'workspace_id' => $workspace->id,
                'upgrade' => $upgrade,
            ],
        );
    }
}
