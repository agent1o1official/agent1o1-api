<?php

namespace App\Nodes\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Add Task Comment', 'Adds a comment to a task.', ActionEffect::External)]
class ZohoProjectsAddTaskCommentNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
            'task_id' => Field::required(Field::text('Task id', 'An id from a previous step (a long number).')),
            'content' => Field::required(Field::textarea('Comment')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $project = $this->numericId($config, 'project_id', 'The project');
        $id = $this->numericId($config, 'task_id', 'The task');
        $comment = $this->projects($run, $config, 'POST', "/projects/{$project}/tasks/{$id}/comments", [], ['content' => $this->requiredString($config, 'content', 'The comment')]);

        return ['added' => true, 'task_id' => $id, 'id' => isset($comment['comments'][0]['id']) ? (string) $comment['comments'][0]['id'] : null];
    }
}
