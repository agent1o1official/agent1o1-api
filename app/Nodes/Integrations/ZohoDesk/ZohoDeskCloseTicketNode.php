<?php

namespace App\Nodes\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Close Ticket', 'Sets a ticket\'s status to Closed.', ActionEffect::Write)]
class ZohoDeskCloseTicketNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'ticket_id', 'The ticket');
        $ticket = $this->desk($run, $config, 'PATCH', "/tickets/{$id}", [], ['status' => 'Closed']);

        return ['closed' => true, 'id' => $id, 'status' => $ticket['status'] ?? 'Closed'];
    }
}
