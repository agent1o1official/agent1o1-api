<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Batch', 'Sends up to 500 different emails in one call and says which went and which were refused.', ActionEffect::External)]
class PostmarkSendBatchNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'messages' => Field::required(Field::json('Messages (JSON list)', 'A list of {"From", "To", "Subject", "HtmlBody" or "TextBody"} objects.', 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $messages = array_values((array) ($this->decoded($config['messages'] ?? null, 'The messages') ?? []));

        if ($messages === [] || count($messages) > 500) {
            throw new InvalidArgumentException('Give between 1 and 500 messages.');
        }

        foreach ($messages as $index => $message) {
            $number = $index + 1;

            if (! is_array($message) || blank($message['From'] ?? null) || blank($message['To'] ?? null) || blank($message['Subject'] ?? null) || (blank($message['HtmlBody'] ?? null) && blank($message['TextBody'] ?? null))) {
                throw new InvalidArgumentException("Message {$number} needs From, To, Subject and HtmlBody or TextBody.");
            }
        }

        $results = (array) $this->postmark($run, $config, 'POST', '/email/batch', $messages);
        $ids = [];
        $failed = [];

        foreach (array_values($results) as $index => $result) {
            if (is_array($result) && (int) ($result['ErrorCode'] ?? 0) === 0) {
                $ids[] = $result['MessageID'] ?? null;
            } else {
                $failed[] = ['position' => $index + 1, 'error' => is_array($result) ? ($result['Message'] ?? 'Refused') : 'Refused'];
            }
        }

        return ['sent' => count($ids), 'message_ids' => $ids, 'failed' => $failed];
    }
}
