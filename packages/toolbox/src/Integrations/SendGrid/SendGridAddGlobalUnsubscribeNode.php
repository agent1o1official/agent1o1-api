<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Global Unsubscribe', 'Stops SendGrid emailing these addresses, whatever the email.', ActionEffect::External)]
class SendGridAddGlobalUnsubscribeNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'emails' => Field::required(Field::emails('Emails')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $emails = $this->emails($config, 'emails');

        if ($emails === [] || count($emails) > 1000) {
            throw new InvalidArgumentException('Give between 1 and 1000 email addresses.');
        }

        $this->sendgrid($run, $config, 'POST', '/asm/suppressions/global', ['recipient_emails' => $emails]);

        return ['unsubscribed' => count($emails), 'emails' => $emails];
    }
}
