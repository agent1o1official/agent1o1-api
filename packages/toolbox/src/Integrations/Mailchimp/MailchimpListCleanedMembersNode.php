<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Cleaned Members', 'Lists the people Mailchimp removed after a bounce, newest first. As a trigger it starts the flow for each one.', ActionEffect::Read)]
#[Trigger('Mailchimp: Member cleaned', 'Starts the flow when Mailchimp cleans an address from an audience (it bounced).')]
class MailchimpListCleanedMembersNode extends AbstractMailchimpMemberTriggerNode
{
    protected function status(): ?string
    {
        return 'cleaned';
    }

    protected function changedField(): string
    {
        return 'last_changed';
    }
}
