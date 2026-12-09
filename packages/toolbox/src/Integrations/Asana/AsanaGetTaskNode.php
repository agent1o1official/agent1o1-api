<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Task', 'Reads a task with its project, section, tags and assignee.', ActionEffect::Read)]
class AsanaGetTaskNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeTask((array) $this->asana($run, $config, 'GET', '/tasks/'.$this->gid($config, 'task_id', 'The task'), ['opt_fields' => self::TASK_FIELDS.',assignee.gid,parent.gid,projects.gid'])['data']);
    }
}
