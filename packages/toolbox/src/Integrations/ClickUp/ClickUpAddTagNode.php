<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Tag to Task', 'Puts a tag on a task. The tag must already exist in the space.', ActionEffect::Write)]
class ClickUpAddTagNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
            'tag' => Field::required(Field::text('Tag name', null, 'Urgent')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->taskId($config);
        $tag = $this->requiredString($config, 'tag', 'The tag');

        $this->clickup($run, $config, 'POST', "/task/{$id}/tag/".rawurlencode($tag));

        return ['added' => true, 'task_id' => $id, 'tag' => $tag];
    }
}
