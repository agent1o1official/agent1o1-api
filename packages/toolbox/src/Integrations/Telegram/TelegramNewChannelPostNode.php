<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('New Channel Post', 'Starts a flow when a post is published in a channel the bot is an admin of. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: New channel post', 'Starts the flow when a post is published in a channel the bot manages.')]
class TelegramNewChannelPostNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'channel_post';
    }
}
