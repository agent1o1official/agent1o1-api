<?php

namespace App\Notifications\Agents;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;
use App\Notifications\Channels\InboxChannel;

/**
 * The platform paused a channel the workspace's agents answer on (coming
 * soon, disabled, beta, or off its plan). Their deployments are kept and
 * answer again once it is back. As with AI providers, the super admin
 * picks in-app only or in-app and email for this one notice.
 */
class ChannelPausedNotification extends AppNotification
{
    public function __construct(
        Workspace $workspace,
        Channel $channel,
        ?string $message,
        string $changeId,
        private readonly bool $sendEmail = false,
    ) {
        parent::__construct(
            workspace: $workspace,
            type: NotificationType::ChannelPaused,
            title: "{$channel->label()} is paused for your agents",
            body: trim(($message ?? '')." Your agents won't answer on {$channel->label()} for now. Their setup there is kept, and they answer again once it's back."),
            data: ['channel' => $channel->value, 'change_id' => $changeId],
        );
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->sendEmail ? [InboxChannel::class, 'mail'] : [InboxChannel::class];
    }

    public function idempotencyKey(): ?string
    {
        return 'channel-paused:'.$this->data['channel'].':'.$this->data['change_id'];
    }
}
