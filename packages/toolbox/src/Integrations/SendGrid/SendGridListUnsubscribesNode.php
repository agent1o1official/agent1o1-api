<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Global Unsubscribes', 'Lists the addresses that unsubscribed from all your email, newest first. As a trigger it starts the flow for each new one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('SendGrid: New unsubscribe', 'Starts the flow when someone unsubscribes from all your email. Checks every few minutes.')]
class SendGridListUnsubscribesNode extends AbstractSendGridSuppressionNode
{
    protected function group(): string
    {
        return 'unsubscribes';
    }

    protected function resultKey(): string
    {
        return 'unsubscribes';
    }
}
