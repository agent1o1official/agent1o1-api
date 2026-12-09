<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Reply', 'Replies to the customer by email from the ticket.', ActionEffect::External)]
class ZohoDeskSendReplyNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
            'to' => Field::required(Field::text('To', 'The customer\'s email.', 'ada@example.com')),
            'from_email' => Field::required(Field::text('From', 'A support address set up in the department.', 'support@acme.com')),
            'content' => Field::required(Field::textarea('Reply', 'Plain text or HTML.')),
            'html' => Field::advanced(Field::boolean('The reply is HTML', null, false)),
            'close' => Field::advanced(Field::boolean('Close the ticket after replying', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'ticket_id', 'The ticket');
        $reply = $this->desk($run, $config, 'POST', "/tickets/{$id}/sendReply", [], [
            'channel' => 'EMAIL',
            'to' => $this->email($config, 'to'),
            'fromEmailAddress' => $this->email($config, 'from_email'),
            'content' => $this->requiredString($config, 'content', 'The reply'),
            'contentType' => ($config['html'] ?? false) ? 'html' : 'plainText',
            'isForward' => false,
        ]);

        if ($config['close'] ?? false) {
            $this->desk($run, $config, 'PATCH', "/tickets/{$id}", [], ['status' => 'Closed']);
        }

        return ['sent' => true, 'ticket_id' => $id, 'thread_id' => isset($reply['id']) ? (string) $reply['id'] : null, 'closed' => (bool) ($config['close'] ?? false)];
    }
}
