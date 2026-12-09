<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Task', 'Deletes a task. Asana keeps it in the deleted items for 30 days.', ActionEffect::Destructive)]
class AsanaDeleteTaskNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');

        $this->asana($run, $config, 'DELETE', "/tasks/{$id}");

        return ['deleted' => true, 'task_id' => $id];
    }
}
