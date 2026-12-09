<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Task', 'Adds a task to a project, optionally assigned and with dates.', ActionEffect::External)]
class ZohoProjectsCreateTaskNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
            'name' => Field::required(Field::text('Task name', null, 'Draft the launch email')),
            'description' => Field::textarea('Description'),
            'owner_id' => Field::advanced($this->userField()),
            'priority' => Field::advanced(Field::select('Priority', ['None' => 'None', 'Low' => 'Low', 'Medium' => 'Medium', 'High' => 'High'])),
            'start_date' => Field::advanced(Field::datetime('Start')),
            'due_date' => Field::advanced(Field::datetime('Due')),
            'task_list_id' => Field::advanced(Field::text('Task list id', 'A long number. Empty puts it in the default list.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->numericId($config, 'project_id', 'The project');
        $owner = $this->optionalId($config, 'owner_id', 'The assignee');
        $list = $this->optionalId($config, 'task_list_id', 'The task list');

        $task = $this->projects($run, $config, 'POST', "/projects/{$project}/tasks", [], array_filter([
            'name' => $this->requiredString($config, 'name', 'The task name'),
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'owners_and_work' => $owner === null ? null : ['owners' => [['add' => [$owner]]]],
            'priority' => in_array($config['priority'] ?? null, ['None', 'Low', 'Medium', 'High'], true) ? $config['priority'] : null,
            'start_date' => $this->date($config, 'start_date'),
            'end_date' => $this->date($config, 'due_date'),
            'tasklist' => $list === null ? null : ['id' => $list],
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeTask((array) ($task['tasks'][0] ?? $task));
    }
}
