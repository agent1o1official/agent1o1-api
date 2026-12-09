<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Transactional SMS', 'Sends one text message through Brevo (needs SMS credits).', ActionEffect::External)]
class BrevoSendSmsNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'sender' => Field::required(Field::text('From', 'Up to 11 letters, or up to 15 digits.', 'Acme')),
            'recipient' => Field::required(Field::text('To', 'International format without the +, or with it.', '+14155550199')),
            'content' => Field::required(Field::textarea('Message')),
            'type' => Field::select('Kind', ['transactional' => 'Transactional (receipts, codes)', 'marketing' => 'Marketing'], 'Marketing messages carry an unsubscribe line and need consent.', 'transactional'),
            'tag' => Field::advanced(Field::text('Tag')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sender = $this->requiredString($config, 'sender', 'The sender');
        $recipient = (string) preg_replace('/[\s().-]+/', '', ltrim(trim((string) ($config['recipient'] ?? '')), '+'));
        $type = (string) ($config['type'] ?? 'transactional');

        if (preg_match('/^(?:[A-Za-z0-9 ]{1,11}|\d{1,15})$/', $sender) !== 1) {
            throw new InvalidArgumentException('The sender is up to 11 letters and digits, or up to 15 digits.');
        }

        if (preg_match('/^[1-9]\d{6,14}$/', $recipient) !== 1) {
            throw new InvalidArgumentException('The recipient must be an international phone number, e.g. +14155550199.');
        }

        $result = (array) $this->brevo($run, $config, 'POST', '/transactionalSMS/sms', [
            'sender' => $sender,
            'recipient' => $recipient,
            'content' => $this->requiredString($config, 'content', 'The message'),
            'type' => in_array($type, ['transactional', 'marketing'], true) ? $type : 'transactional',
            'tag' => filled($config['tag'] ?? null) ? (string) $config['tag'] : null,
        ]);

        return ['sent' => true, 'message_id' => $result['messageId'] ?? null, 'credits_used' => $result['usedCredits'] ?? null, 'credits_left' => $result['remainingCredits'] ?? null, 'recipient' => $recipient];
    }
}
