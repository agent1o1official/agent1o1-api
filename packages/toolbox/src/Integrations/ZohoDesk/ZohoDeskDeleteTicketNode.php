<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Ticket to Trash', 'Moves a ticket to the trash, where Zoho Desk keeps it for 30 days.', ActionEffect::Destructive)]
class ZohoDeskDeleteTicketNode extends AbstractZohoDeskNode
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

        $this->desk($run, $config, 'POST', '/tickets/moveToTrash', [], ['ticketIds' => [$id]]);

        return ['trashed' => true, 'id' => $id];
    }
}
