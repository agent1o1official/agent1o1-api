<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Search Tickets', 'Finds tickets by words in the subject, a customer\'s email, a status or a ticket number.', ActionEffect::Read)]
class ZohoDeskSearchTicketsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'subject' => Field::text('Subject contains'),
            'email' => Field::advanced(Field::text('Customer email')),
            'status' => Field::advanced(Field::text('Status')),
            'number' => Field::advanced(Field::text('Ticket number')),
            'limit' => Field::integer('Max results', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = array_filter([
            'subject' => filled($config['subject'] ?? null) ? trim((string) $config['subject']) : null,
            'email' => filled($config['email'] ?? null) ? $this->email($config) : null,
            'status' => filled($config['status'] ?? null) ? trim((string) $config['status']) : null,
            'ticketNumber' => filled($config['number'] ?? null) ? trim((string) $config['number']) : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($query === []) {
            throw new InvalidArgumentException('Give at least one thing to search by.');
        }

        $tickets = $this->listAll($run, $config, '/tickets/search', $query, $this->limit($config, 25, 100));

        return ['tickets' => array_map($this->shapeTicket(...), $tickets), 'count' => count($tickets)];
    }
}
