<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Sent Message', 'Reads one sent email with its recipients, status and every event (delivered, opened, clicked...).', ActionEffect::Read)]
class PostmarkGetOutboundMessageNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::text('Message id', 'The id Send Email returned.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $message = (array) $this->postmark($run, $config, 'GET', '/messages/outbound/'.$this->pathPart($config, 'message_id', 'The message id').'/details');

        return [
            ...$this->shapeMessage($message),
            'events' => array_values(array_map(fn (array $event): array => ['type' => $event['Type'] ?? null, 'at' => $event['ReceivedAt'] ?? null, 'recipient' => $event['Recipient'] ?? null, 'details' => $event['Details'] ?? null], array_filter((array) ($message['MessageEvents'] ?? []), 'is_array'))),
        ];
    }
}
