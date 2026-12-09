<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Member Joined', 'Starts a flow when someone joins a group the bot is in. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Member joined', 'Starts the flow when someone joins a group or supergroup the bot is in.')]
class TelegramMemberJoinedNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'member_joined';
    }
}
