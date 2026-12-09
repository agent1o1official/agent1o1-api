<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Batch', 'Sends up to 100 different emails in one call (each with its own recipient and content). Does not take attachments or scheduling.', ActionEffect::External)]
class ResendSendBatchNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'messages' => Field::required(Field::json('Messages (JSON list)', 'A list of {"from", "to", "subject", "html" or "text"} objects.', 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $messages = array_values((array) ($this->decoded($config['messages'] ?? null, 'The messages') ?? []));

        if ($messages === [] || count($messages) > 100) {
            throw new InvalidArgumentException('Give between 1 and 100 messages.');
        }

        foreach ($messages as $index => $message) {
            $number = $index + 1;

            if (! is_array($message) || blank($message['from'] ?? null) || blank($message['subject'] ?? null) || blank($message['to'] ?? null) || (blank($message['html'] ?? null) && blank($message['text'] ?? null))) {
                throw new InvalidArgumentException("Message {$number} needs from, to, subject and html or text.");
            }

            foreach ((array) $message['to'] as $address) {
                $this->email(['e' => $address], 'e');
            }
        }

        $sent = (array) $this->resend($run, $config, 'POST', '/emails/batch', $messages);
        $ids = array_values(array_filter(array_map(fn (mixed $item): ?string => is_array($item) ? ($item['id'] ?? null) : null, (array) ($sent['data'] ?? []))));

        return ['sent' => count($ids), 'ids' => $ids];
    }
}
