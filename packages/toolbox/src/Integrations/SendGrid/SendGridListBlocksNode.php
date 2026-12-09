<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Blocks', 'Lists the addresses whose mail was blocked by the receiving server, newest first. As a trigger it starts the flow for each new one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('SendGrid: New block', 'Starts the flow when mail to an address is blocked. Checks every few minutes.')]
class SendGridListBlocksNode extends AbstractSendGridSuppressionNode
{
    protected function group(): string
    {
        return 'blocks';
    }

    protected function resultKey(): string
    {
        return 'blocks';
    }
}
