<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Member Left', 'Starts a flow when someone leaves, or is removed from, a group the bot is in. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Member left', 'Starts the flow when someone leaves or is removed from a group the bot is in.')]
class TelegramMemberLeftNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'member_left';
    }
}
