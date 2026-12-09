<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unsubscribe Member', 'Unsubscribes a person from an audience. They stay on it as unsubscribed, so they can\'t be emailed.', ActionEffect::Write)]
class MailchimpUnsubscribeMemberNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeMember((array) $this->mailchimp($run, $config, 'PATCH', $this->memberPath($config), ['status' => 'unsubscribed']));
    }
}
