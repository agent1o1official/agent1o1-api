<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Contacts to List', 'Puts up to 150 existing contacts on a list by email.', ActionEffect::Write)]
class BrevoAddContactsToListNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'emails' => Field::required(Field::list('Emails', 'Up to 150.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->numericId($config, 'list_id', 'The list');
        $emails = $this->emailList($config);

        $result = (array) $this->brevo($run, $config, 'POST', "/contacts/lists/{$list}/contacts/add", ['emails' => $emails]);

        return ['added' => count((array) ($result['contacts']['success'] ?? $emails)), 'failed' => array_values((array) ($result['contacts']['failure'] ?? [])), 'list_id' => $list];
    }
}
