<?php

namespace Agent1o1\Toolbox\Integrations\Email;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Email', 'Sends an email through the connected SMTP server, with optional Cc, Bcc, Reply-To, HTML and attachments.', ActionEffect::External, type: 'email_send')]
class EmailSendEmailNode extends AbstractEmailNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['to', 'subject', 'body'],
            'properties' => [
                ...$this->credentialFields(),
                'to' => Field::emails('To', 'Who to send it to. Separate several addresses with commas.'),
                ...$this->messageFields(),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $to = $this->addresses($config['to'] ?? null, 'To');

        if ($to === []) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }

        $account = $this->resolveCredentialData($run, $config);
        $message = $this->buildMessage($config, $account, $to);

        $this->deliver($account, $message);

        return [
            'sent' => true,
            'message_id' => $this->messageId($message),
            'from' => $this->mailer()->sender($account)['address'],
            'to' => $to,
            'cc' => $this->addresses($config['cc'] ?? null, 'Cc'),
            'bcc' => $this->addresses($config['bcc'] ?? null, 'Bcc'),
            'subject' => $message->getSubject(),
            'attachment_count' => count($message->getAttachments()),
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
