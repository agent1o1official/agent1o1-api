<?php

namespace App\Nodes\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use App\Enums\Agents\ActionEffect;

#[Node('List Bounces', 'Lists the addresses that bounced, newest first. As a trigger it starts the flow for each new one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('SendGrid: New bounce', 'Starts the flow when an email to an address bounces. Checks every few minutes.')]
class SendGridListBouncesNode extends AbstractSendGridSuppressionNode
{
    protected function group(): string
    {
        return 'bounces';
    }

    protected function resultKey(): string
    {
        return 'bounces';
    }
}
