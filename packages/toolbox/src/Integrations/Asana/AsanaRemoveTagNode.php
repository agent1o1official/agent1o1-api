<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Tag from Task', 'Takes a tag off a task.', ActionEffect::Write)]
class AsanaRemoveTagNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'workspace_id' => $this->workspaceField(),
            'tag_id' => Field::required(Field::dynamic('Tag', 'asana.tags', null, 'Urgent', dependsOn: ['workspace_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $tag = $this->gid($config, 'tag_id', 'The tag');

        $this->asana($run, $config, 'POST', "/tasks/{$id}/removeTag", [], ['tag' => $tag]);

        return ['removed' => true, 'task_id' => $id, 'tag_id' => $tag];
    }
}
