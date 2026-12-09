<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Task', 'Deletes a task for good.', ActionEffect::Destructive)]
class ClickUpDeleteTaskNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->taskId($config);

        $this->clickup($run, $config, 'DELETE', "/task/{$id}");

        return ['deleted' => true, 'task_id' => $id];
    }
}
