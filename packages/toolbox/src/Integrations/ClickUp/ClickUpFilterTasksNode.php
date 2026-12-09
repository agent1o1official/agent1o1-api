<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Tasks in Workspace', 'Finds tasks across a whole workspace by assignee, status, list or dates.', ActionEffect::Read)]
class ClickUpFilterTasksNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required($this->workspaceField()),
            'list_ids' => Field::advanced(Field::list('Only lists', 'One list id per row.')),
            'assignee_ids' => Field::advanced(Field::list('Assigned to', 'One user id per row.')),
            'statuses' => Field::advanced(Field::list('Only statuses', 'One status name per row.')),
            'due_before' => Field::advanced(Field::datetime('Due before')),
            'updated_after' => Field::advanced(Field::datetime('Changed after')),
            'include_closed' => Field::advanced(Field::boolean('Include closed tasks', null, false)),
            'limit' => Field::integer('Max results', null, 50, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->clickup($run, $config, 'GET', '/team/'.$this->numericId($config, 'workspace_id', 'The workspace').'/task', [
            'list_ids' => $this->numericIds($config['list_ids'] ?? [], 'A list') ?: null,
            'assignees' => $this->numericIds($config['assignee_ids'] ?? [], 'A user') ?: null,
            'statuses' => array_values(array_filter(array_map(fn (mixed $status): string => trim((string) $status), (array) ($config['statuses'] ?? [])))) ?: null,
            'due_date_lt' => $this->millis($config, 'due_before'),
            'date_updated_gt' => $this->millis($config, 'updated_after'),
            'include_closed' => (bool) ($config['include_closed'] ?? false),
            'order_by' => 'updated',
            'reverse' => true,
        ]);
        $tasks = array_slice(array_values(array_filter((array) ($found['tasks'] ?? []), 'is_array')), 0, $this->limit($config, 50, 100));

        return ['tasks' => array_map($this->shapeTask(...), $tasks), 'count' => count($tasks)];
    }
}
