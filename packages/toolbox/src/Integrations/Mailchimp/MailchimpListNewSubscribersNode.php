<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Subscribers', 'Lists the people who subscribed lately, newest first. As a trigger it starts the flow for each new subscriber.', ActionEffect::Read)]
#[Trigger('Mailchimp: New subscriber', 'Starts the flow when someone subscribes to a Mailchimp audience.')]
class MailchimpListNewSubscribersNode extends AbstractMailchimpMemberTriggerNode
{
    protected function status(): ?string
    {
        return 'subscribed';
    }

    protected function changedField(): string
    {
        return 'timestamp_opt';
    }
}
