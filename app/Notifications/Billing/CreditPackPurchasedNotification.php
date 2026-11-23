<?php

namespace App\Notifications\Billing;

use App\Enums\Notifications\NotificationType;
use App\Models\Billing\CreditPack;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;

/**
 * Sent once a credit pack's payment has settled and its credits are in the
 * workspace's wallet.
 */
class CreditPackPurchasedNotification extends AppNotification
{
    public function __construct(Workspace $workspace, CreditPack $pack)
    {
        $credits = number_format($pack->credits_amount);

        parent::__construct(
            workspace: $workspace,
            type: NotificationType::CreditPackPurchased,
            title: "{$credits} credits added to {$workspace->name}",
            body: "Your credit pack purchase went through. {$credits} credits are in your wallet and never expire.",
            data: [
                'workspace_id' => $workspace->id,
                'credit_pack_id' => $pack->id,
                'credits' => $pack->credits_amount,
            ],
        );
    }

    public function idempotencyKey(): ?string
    {
        return 'credit-pack-purchased:'.$this->data['credit_pack_id'];
    }
}
