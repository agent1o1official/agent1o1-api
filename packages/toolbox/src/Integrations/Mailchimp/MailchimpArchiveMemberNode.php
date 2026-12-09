<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Archive Member', 'Archives a person: removes them from the audience\'s active list but keeps their history, and they can be added again.', ActionEffect::Destructive)]
class MailchimpArchiveMemberNode extends AbstractMailchimpNode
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
        $this->mailchimp($run, $config, 'DELETE', $this->memberPath($config));

        return ['archived' => true, 'list_id' => $this->listId($config), 'email' => $this->email($config)];
    }
}
