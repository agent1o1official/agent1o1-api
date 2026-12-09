<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Close Ticket', 'Sets a ticket\'s status to Closed.', ActionEffect::Write)]
class ZohoDeskCloseTicketNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'ticket_id', 'The ticket');
        $ticket = $this->desk($run, $config, 'PATCH', "/tickets/{$id}", [], ['status' => 'Closed']);

        return ['closed' => true, 'id' => $id, 'status' => $ticket['status'] ?? 'Closed'];
    }
}
