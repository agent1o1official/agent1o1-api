<?php

namespace App\Notifications\Agents;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;
use App\Notifications\Channels\InboxChannel;

/**
 * A channel the platform had paused for the workspace's agents is back on:
 * their deployments there answer again, with nothing to set up.
 */
class ChannelResumedNotification extends AppNotification
{
    public function __construct(
        Workspace $workspace,
        Channel $channel,
        string $changeId,
        private readonly bool $sendEmail = false,
    ) {
        parent::__construct(
            workspace: $workspace,
            type: NotificationType::ChannelResumed,
            title: "{$channel->label()} is back on",
            body: "Your agents answer on {$channel->label()} again. Nothing to do on your side.",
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
        return 'channel-resumed:'.$this->data['channel'].':'.$this->data['change_id'];
    }
}
