<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('Create Ticket', 'Opens a ticket for a customer, found by their email or created with it.', ActionEffect::External)]
class ZohoDeskCreateTicketNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'department_id' => Field::required($this->departmentField()),
            'subject' => Field::required(Field::text('Subject', null, 'Cannot log in')),
            'email' => Field::required(Field::text('Customer email', null, 'ada@example.com')),
            'contact_name' => Field::advanced(Field::text('Customer name', 'Used when the customer is new.')),
            'description' => Field::textarea('Description'),
            'priority' => Field::advanced(Field::select('Priority', ['Low' => 'Low', 'Medium' => 'Medium', 'High' => 'High'])),
            'status' => Field::advanced(Field::text('Status', 'Empty uses Open.')),
            'channel' => Field::advanced(Field::select('Channel', ['Email' => 'Email', 'Web' => 'Web', 'Phone' => 'Phone', 'Chat' => 'Chat', 'Forums' => 'Forums'], null, 'Web')),
            'assignee_id' => $this->agentField(),
            'due_date' => Field::advanced(Field::datetime('Due')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'By API name, e.g. {"cf_plan": "Gold"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = $this->email($config);
        $name = trim((string) ($config['contact_name'] ?? '')) ?: strstr($email, '@', true);
        $due = filled($config['due_date'] ?? null) ? Carbon::parse((string) $config['due_date'])->utc()->format('Y-m-d\\TH:i:s.v\\Z') : null;

        $ticket = $this->desk($run, $config, 'POST', '/tickets', [], array_filter([
            'departmentId' => $this->numericId($config, 'department_id', 'The department'),
            'subject' => $this->requiredString($config, 'subject', 'The subject'),
            'email' => $email,
            'contact' => ['email' => $email, 'lastName' => $name],
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'priority' => in_array($config['priority'] ?? null, ['Low', 'Medium', 'High'], true) ? $config['priority'] : null,
            'status' => filled($config['status'] ?? null) ? trim((string) $config['status']) : null,
            'channel' => filled($config['channel'] ?? null) ? trim((string) $config['channel']) : 'Web',
            'assigneeId' => $this->optionalId($config, 'assignee_id', 'The agent'),
            'dueDate' => $due,
            'cf' => $this->customFields($config) ?: null,
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeTicket($ticket);
    }
}
