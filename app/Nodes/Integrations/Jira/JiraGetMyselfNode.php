<?php

namespace App\Nodes\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Current User', 'Gets the person the Jira account belongs to.', ActionEffect::Read)]
class JiraGetMyselfNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeUser($this->request($run, $config, 'GET', '/myself'));
    }
}
