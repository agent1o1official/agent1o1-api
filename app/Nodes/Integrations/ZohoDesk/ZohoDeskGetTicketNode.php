<?php

namespace App\Nodes\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Ticket', 'Reads a ticket with its contact and agent. Says whether it exists.', ActionEffect::Read)]
class ZohoDeskGetTicketNode extends AbstractZohoDeskNode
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
        $response = $this->deskResponse($run, $config, 'GET', "/tickets/{$id}", ['include' => 'contacts,assignee']);

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeTicket((array) $response->json()), 'found' => true];
    }
}
