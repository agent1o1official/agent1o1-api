<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Invalid Emails', 'Lists the addresses SendGrid found invalid, newest first. As a trigger it starts the flow for each new one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('SendGrid: New invalid email', 'Starts the flow when an address turns out to be invalid. Checks every few minutes.')]
class SendGridListInvalidEmailsNode extends AbstractSendGridSuppressionNode
{
    protected function group(): string
    {
        return 'invalid_emails';
    }

    protected function resultKey(): string
    {
        return 'invalid_emails';
    }
}
