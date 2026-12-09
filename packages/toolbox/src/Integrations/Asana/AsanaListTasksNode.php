<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

#[Node('List Tasks', 'Lists the tasks of a project or section, or the tasks assigned to someone, optionally only those changed lately.', ActionEffect::Read)]
class AsanaListTasksNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::advanced($this->projectField()),
            'section_id' => Field::advanced(Field::dynamic('Section', 'asana.sections', null, 'To do', dependsOn: ['project_id'])),
            'assignee' => Field::advanced(Field::text('Assigned to', 'me, or a user id. Needs a workspace.')),
            'status' => Field::advanced(Field::select('Show', ['any' => 'All tasks', 'open' => 'Not completed', 'done' => 'Completed'], null, 'any')),
            'modified_after' => Field::advanced(Field::datetime('Changed after')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'any');
        $query = ['opt_fields' => self::TASK_FIELDS, 'modified_since' => filled($config['modified_after'] ?? null) ? Carbon::parse((string) $config['modified_after'])->utc()->toIso8601String() : null, 'completed_since' => $status === 'open' ? 'now' : null];

        if (filled($config['section_id'] ?? null)) {
            $path = '/sections/'.$this->gid($config, 'section_id', 'The section').'/tasks';
        } elseif (filled($config['project_id'] ?? null)) {
            $path = '/projects/'.$this->gid($config, 'project_id', 'The project').'/tasks';
        } elseif (filled($config['assignee'] ?? null)) {
            $path = '/tasks';
            $query += ['assignee' => $this->person($config['assignee']), 'workspace' => $this->workspace($run, $config)];
        } else {
            throw new InvalidArgumentException('Pick a project, a section or an assignee to list tasks of.');
        }

        $tasks = $this->listAll($run, $config, $path, $query, $this->limit($config, 50));

        if ($status === 'done') {
            $tasks = array_values(array_filter($tasks, fn (array $task): bool => (bool) ($task['completed'] ?? false)));
        }

        return ['tasks' => array_map($this->shapeTask(...), $tasks), 'count' => count($tasks)];
    }
}
