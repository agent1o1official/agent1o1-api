<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Ticket', 'Changes a ticket\'s subject, status, priority, department or agent. Only what is filled in changes.', ActionEffect::Write)]
class ZohoDeskUpdateTicketNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'ticket_id' => Field::required(Field::text('Ticket id', 'An id from a previous step (a long number).')),
            'subject' => Field::text('Subject'),
            'status' => Field::text('Status', 'e.g. Open, On Hold, Closed.'),
            'priority' => Field::select('Priority', ['Low' => 'Low', 'Medium' => 'Medium', 'High' => 'High']),
            'department_id' => Field::advanced($this->departmentField()),
            'assignee_id' => $this->agentField(),
            'description' => Field::advanced(Field::textarea('Description')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'By API name, e.g. {"cf_plan": "Gold"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'ticket_id', 'The ticket');
        $body = array_filter([
            'subject' => filled($config['subject'] ?? null) ? trim((string) $config['subject']) : null,
            'status' => filled($config['status'] ?? null) ? trim((string) $config['status']) : null,
            'priority' => in_array($config['priority'] ?? null, ['Low', 'Medium', 'High'], true) ? $config['priority'] : null,
            'departmentId' => $this->optionalId($config, 'department_id', 'The department'),
            'assigneeId' => $this->optionalId($config, 'assignee_id', 'The agent'),
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'cf' => $this->customFields($config) ?: null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeTicket($this->desk($run, $config, 'PATCH', "/tickets/{$id}", [], $body));
    }
}
