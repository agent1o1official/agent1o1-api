<?php

namespace App\Nodes\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Project', 'Gets one project, with its lead, type and description.', ActionEffect::Read)]
class JiraGetProjectNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'project' => Field::required(Field::dynamic('Project', 'jira.projects', 'Pick a project, or give its key, e.g. APP.', 'APP')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeProject($this->request($run, $config, 'GET', '/project/'.rawurlencode($this->projectKey($config)), ['expand' => 'description,lead']));
    }
}
