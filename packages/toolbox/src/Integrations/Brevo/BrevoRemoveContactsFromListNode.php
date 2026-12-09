<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Contacts from List', 'Takes up to 150 contacts off a list by email (they stay in Brevo).', ActionEffect::Write)]
class BrevoRemoveContactsFromListNode extends AbstractBrevoNode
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

        $this->brevo($run, $config, 'POST', "/contacts/lists/{$list}/contacts/remove", ['emails' => $emails]);

        return ['removed' => count($emails), 'list_id' => $list];
    }
}
