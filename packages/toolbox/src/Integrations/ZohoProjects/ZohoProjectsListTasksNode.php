<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tasks', 'Lists tasks of one project, or of the whole portal, newest first.', ActionEffect::Read)]
class ZohoProjectsListTasksNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::advanced($this->projectField()),
            'status' => Field::advanced(Field::select('Status', ['notcompleted' => 'Not completed', 'completed' => 'Completed', 'all' => 'All'], null, 'notcompleted')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->optionalId($config, 'project_id', 'The project');
        $tasks = $this->listAll($run, $config, $project === null ? '/tasks' : "/projects/{$project}/tasks", 'tasks', [
            'status' => match ($config['status'] ?? 'notcompleted') {
                'completed' => 'completed',
                'all' => null,
                default => 'notcompleted',
            },
            'sort_by' => 'DESC(created_time)',
        ], $this->limit($config, 50));

        return ['tasks' => array_map($this->shapeTask(...), $tasks), 'count' => count($tasks)];
    }
}
