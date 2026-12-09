<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Updated Members', 'Lists the people whose details changed lately (profile, status, tags), newest change first. As a trigger it starts the flow for each change.', ActionEffect::Read)]
#[Trigger('Mailchimp: Member updated', 'Starts the flow when a person on a Mailchimp audience is added or changes (profile, status or tags).')]
class MailchimpListUpdatedMembersNode extends AbstractMailchimpMemberTriggerNode
{
    protected function status(): ?string
    {
        return null;
    }

    protected function changedField(): string
    {
        return 'last_changed';
    }
}
