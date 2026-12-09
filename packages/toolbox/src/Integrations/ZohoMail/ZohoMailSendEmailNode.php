<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Send Email', 'Sends an email from the connected account.', ActionEffect::External)]
class ZohoMailSendEmailNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'to' => Field::required(Field::emails('To')),
            'subject' => Field::required(Field::text('Subject')),
            'content' => Field::required(Field::textarea('Message')),
            'html' => Field::advanced(Field::boolean('The message is HTML', null, false)),
            'cc' => Field::advanced(Field::emails('Cc')),
            'bcc' => Field::advanced(Field::emails('Bcc')),
            'from' => Field::advanced(Field::text('From', 'An address of the account. Empty uses the main address.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $to = $this->addresses($config, 'to', true);
        $from = filled($config['from'] ?? null) ? $this->addresses($config, 'from', true)[0] : null;

        if ($from === null) {
            $id = $this->accountId($run, $config);
            $mine = collect((array) ($this->mail($run, $config, 'GET', 'accounts')['data'] ?? []))->first(fn (mixed $account): bool => is_array($account) && (string) ($account['accountId'] ?? '') === $id);
            $from = $mine['primaryEmailAddress'] ?? $mine['mailboxAddress'] ?? throw new RuntimeException('Zoho Mail did not show the address to send from. Fill in From.');
        }

        $sent = $this->account($run, $config, 'POST', '/messages', [], array_filter([
            'fromAddress' => $from,
            'toAddress' => implode(',', $to),
            'ccAddress' => $this->addresses($config, 'cc') ? implode(',', $this->addresses($config, 'cc')) : null,
            'bccAddress' => $this->addresses($config, 'bcc') ? implode(',', $this->addresses($config, 'bcc')) : null,
            'subject' => $this->requiredString($config, 'subject', 'The subject'),
            'content' => $this->requiredString($config, 'content', 'The message'),
            'mailFormat' => ($config['html'] ?? false) ? 'html' : 'plaintext',
        ], fn (mixed $value): bool => $value !== null));

        return ['sent' => true, 'from' => $from, 'to' => $to, 'id' => isset($sent['data']['messageId']) ? (string) $sent['data']['messageId'] : null];
    }
}
