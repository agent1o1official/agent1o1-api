<?php

namespace App\Notifications\Agents;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Notifications\NotificationType;
use App\Models\Workspaces\Workspace;
use App\Notifications\AppNotification;

/**
 * A channel someone asked to hear about ("Notify me" on its coming-soon
 * card) can now be set up in their workspace. Sent once per person.
 */
class ChannelAvailableNotification extends AppNotification
{
    public function __construct(Workspace $workspace, Channel $channel)
    {
        parent::__construct(
            workspace: $workspace,
            type: NotificationType::ChannelAvailable,
            title: "{$channel->label()} is ready for your agents",
            body: "You asked us to let you know: you can now set your agents up on {$channel->label()}. Open an agent and pick it under External Channels.",
            data: ['channel' => $channel->value],
        );
    }

    public function idempotencyKey(): ?string
    {
        return 'channel-available:'.$this->data['channel'].':'.$this->workspaceId;
    }
}
