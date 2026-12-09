<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Deletes a marketing contact by email. This can\'t be undone.', ActionEffect::Destructive)]
class SendGridDeleteContactNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = $this->email($config);
        $contact = $this->findContact($run, $config, $email);

        if ($contact === null || ! isset($contact['id'])) {
            return ['deleted' => false, 'found' => false, 'email' => $email];
        }

        $result = (array) $this->sendgrid($run, $config, 'DELETE', '/marketing/contacts', query: ['ids' => $contact['id']]);

        return ['deleted' => true, 'found' => true, 'email' => $email, 'job_id' => $result['job_id'] ?? null];
    }
}
