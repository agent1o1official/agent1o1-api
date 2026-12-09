<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Contact from List', 'Takes a contact off a marketing list. They stay in SendGrid.', ActionEffect::Write)]
class SendGridRemoveContactFromListNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->identifier($config, 'list_id', 'The list');
        $email = $this->email($config);
        $contact = $this->findContact($run, $config, $email);

        if ($contact === null || ! isset($contact['id'])) {
            return ['removed' => false, 'found' => false, 'email' => $email];
        }

        $this->sendgrid($run, $config, 'DELETE', '/marketing/lists/'.rawurlencode($id).'/contacts', query: ['contact_ids' => $contact['id']]);

        return ['removed' => true, 'found' => true, 'email' => $email, 'list_id' => $id];
    }
}
