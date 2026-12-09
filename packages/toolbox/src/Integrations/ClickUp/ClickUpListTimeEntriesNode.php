<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Time Entries', 'Lists the time entries of a workspace in a date range (the last 30 days by default).', ActionEffect::Read)]
class ClickUpListTimeEntriesNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required($this->workspaceField()),
            'from' => Field::advanced(Field::datetime('From')),
            'to' => Field::advanced(Field::datetime('To')),
            'assignee_id' => Field::advanced(Field::text('Whose time', 'A user id. Empty is the connected user.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->clickup($run, $config, 'GET', '/team/'.$this->numericId($config, 'workspace_id', 'The workspace').'/time_entries', [
            'start_date' => $this->millis($config, 'from'),
            'end_date' => $this->millis($config, 'to'),
            'assignee' => filled($config['assignee_id'] ?? null) ? $this->numericId($config, 'assignee_id', 'The user') : null,
        ]);
        $entries = array_values(array_filter((array) ($found['data'] ?? []), 'is_array'));

        return ['entries' => array_map(fn (array $entry): array => ['id' => $entry['id'] ?? null, 'task_id' => data_get($entry, 'task.id'), 'task' => data_get($entry, 'task.name'), 'user' => data_get($entry, 'user.username'), 'minutes' => isset($entry['duration']) ? (int) round(((int) $entry['duration']) / 60000) : null, 'started_at' => $this->isoFromMillis($entry['start'] ?? null), 'description' => $entry['description'] ?? null], $entries), 'count' => count($entries)];
    }
}
