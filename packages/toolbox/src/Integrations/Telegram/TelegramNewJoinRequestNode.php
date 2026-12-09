<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Join Request', 'Starts a flow when someone asks to join a group or channel that approves its members. Pair it with Approve or Decline Join Request. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Join request', 'Starts the flow when someone asks to join a chat the bot administers.')]
class TelegramNewJoinRequestNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'chat_join_request';
    }
}
