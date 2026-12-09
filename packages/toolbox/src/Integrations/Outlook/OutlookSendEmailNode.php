<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Email', 'Sends an email from the connected Outlook account.', ActionEffect::External)]
class OutlookSendEmailNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'to' => Field::required(Field::emails('To')),
            'cc' => Field::emails('Cc'),
            'subject' => Field::required(Field::text('Subject')),
            'body' => Field::required(Field::textarea('Body')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, '/me/sendMail', $config, [
            'message' => [
                'subject' => $config['subject'],
                'body' => ['contentType' => 'Text', 'content' => $config['body']],
                'toRecipients' => $this->recipients($config['to']),
                'ccRecipients' => $this->recipients($config['cc'] ?? null),
            ],
        ]);
    }
}
