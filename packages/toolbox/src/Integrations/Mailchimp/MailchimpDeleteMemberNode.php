<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Member Permanently', 'Deletes a person and their history for good (for privacy requests). They can\'t be added back.', ActionEffect::Destructive)]
class MailchimpDeleteMemberNode extends AbstractMailchimpNode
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
        $this->mailchimp($run, $config, 'POST', $this->memberPath($config).'/actions/delete-permanent');

        return ['deleted' => true, 'list_id' => $this->listId($config), 'email' => $this->email($config)];
    }
}
