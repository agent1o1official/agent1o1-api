<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Current User', 'Gets the person the Jira account belongs to.', ActionEffect::Read)]
class JiraGetMyselfNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeUser($this->request($run, $config, 'GET', '/myself'));
    }
}
