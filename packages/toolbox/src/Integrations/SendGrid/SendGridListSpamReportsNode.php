<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Spam Reports', 'Lists the people who marked your email as spam, newest first. As a trigger it starts the flow for each new one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('SendGrid: New spam report', 'Starts the flow when someone marks your email as spam. Checks every few minutes.')]
class SendGridListSpamReportsNode extends AbstractSendGridSuppressionNode
{
    protected function group(): string
    {
        return 'spam_reports';
    }

    protected function resultKey(): string
    {
        return 'spam_reports';
    }
}
