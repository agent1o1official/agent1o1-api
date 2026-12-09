<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Project', 'Deletes a project and its issues. With "Keep in the trash" it can be restored for a while.', ActionEffect::Destructive)]
class JiraDeleteProjectNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'project' => Field::required(Field::dynamic('Project', 'jira.projects', 'Pick a project, or give its key, e.g. APP.', 'APP')),
            'enable_undo' => Field::boolean('Keep in the trash', 'Lets the project be restored from Jira\'s trash. Turn off to delete it for good.', true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $key = $this->projectKey($config);

        $this->request($run, $config, 'DELETE', '/project/'.rawurlencode($key), ['enableUndo' => ($config['enable_undo'] ?? true) === false ? 'false' : 'true']);

        return ['deleted' => true, 'key' => $key];
    }
}
