<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Unsubscribes', 'Lists the people who unsubscribed lately, newest first. As a trigger it starts the flow for each unsubscribe.', ActionEffect::Read)]
#[Trigger('Mailchimp: Unsubscribed', 'Starts the flow when someone unsubscribes from a Mailchimp audience.')]
class MailchimpListUnsubscribesNode extends AbstractMailchimpMemberTriggerNode
{
    protected function status(): ?string
    {
        return 'unsubscribed';
    }

    protected function changedField(): string
    {
        return 'last_changed';
    }
}
