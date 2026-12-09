<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Issue', 'Deletes an issue for good.', ActionEffect::Destructive)]
class JiraDeleteIssueNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'delete_subtasks' => Field::boolean('Delete its sub-tasks too', 'Jira refuses to delete an issue that has sub-tasks unless this is on.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $key = $this->issueKey($config);

        $this->request($run, $config, 'DELETE', '/issue/'.rawurlencode($key), ['deleteSubtasks' => ($config['delete_subtasks'] ?? false) === true ? 'true' : 'false']);

        return ['deleted' => true, 'key' => $key];
    }
}
