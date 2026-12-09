<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tickets', 'Lists tickets, newest first, optionally of one department, status or agent.', ActionEffect::Read)]
class ZohoDeskListTicketsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'department_id' => Field::advanced($this->departmentField()),
            'status' => Field::advanced(Field::text('Status', 'e.g. Open, On Hold, Closed. Several can be separated by commas.')),
            'assignee_id' => Field::advanced($this->agentField('Assigned to')),
            'order' => Field::advanced(Field::select('Newest by', ['createdTime' => 'Created', 'modifiedTime' => 'Last changed'], null, 'createdTime')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $order = ($config['order'] ?? 'createdTime') === 'modifiedTime' ? 'modifiedTime' : 'createdTime';
        $tickets = $this->listAll($run, $config, '/tickets', [
            'sortBy' => '-'.$order,
            'departmentId' => $this->optionalId($config, 'department_id', 'The department'),
            'status' => filled($config['status'] ?? null) ? trim((string) $config['status']) : null,
            'assignee' => $this->optionalId($config, 'assignee_id', 'The agent'),
            'include' => 'contacts,assignee',
        ], $this->limit($config, 50));

        return ['tickets' => array_map($this->shapeTicket(...), $tickets), 'count' => count($tickets)];
    }
}
