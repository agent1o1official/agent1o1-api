<?php

namespace App\Nodes\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Add Tag to Task', 'Puts a tag on a task.', ActionEffect::Write)]
class AsanaAddTagNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '1204567890123456')),
            'workspace_id' => $this->workspaceField(),
            'tag_id' => Field::required(Field::dynamic('Tag', 'asana.tags', null, 'Urgent', dependsOn: ['workspace_id'])),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'task_id', 'The task');
        $tag = $this->gid($config, 'tag_id', 'The tag');

        $this->asana($run, $config, 'POST', "/tasks/{$id}/addTag", [], ['tag' => $tag]);

        return ['added' => true, 'task_id' => $id, 'tag_id' => $tag];
    }
}
