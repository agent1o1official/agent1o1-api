<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Log Time', 'Records time spent on a task.', ActionEffect::Write)]
class ClickUpCreateTimeEntryNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required($this->workspaceField()),
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
            'minutes' => Field::required(Field::integer('Minutes', null, 30, 1, 1440)),
            'started_at' => Field::advanced(Field::datetime('Started', 'Empty is now.')),
            'description' => Field::advanced(Field::text('Note')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $workspace = $this->numericId($config, 'workspace_id', 'The workspace');
        $minutes = (int) ($config['minutes'] ?? 0);

        if ($minutes < 1 || $minutes > 1440) {
            throw new InvalidArgumentException('Minutes must be between 1 and 1440.');
        }

        $entry = (array) ($this->clickup($run, $config, 'POST', "/team/{$workspace}/time_entries", [], [
            'tid' => $this->taskId($config),
            'start' => $this->millis($config, 'started_at') ?? now()->getTimestampMs(),
            'duration' => $minutes * 60000,
            'description' => filled($config['description'] ?? null) ? trim((string) $config['description']) : null,
        ])['data'] ?? []);

        return ['id' => $entry['id'] ?? null, 'task_id' => trim((string) $config['task_id']), 'minutes' => $minutes];
    }
}
