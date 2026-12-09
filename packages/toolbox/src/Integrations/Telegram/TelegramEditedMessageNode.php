<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('Message Edited', 'Starts a flow when someone edits a message the bot can see. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Message edited', 'Starts the flow when a message in a chat the bot is in is edited.')]
class TelegramEditedMessageNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'edited_message';
    }
}
