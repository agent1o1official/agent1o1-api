<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Projects', 'Lists the projects the account can see.', ActionEffect::Read)]
class JiraListProjectsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'query' => Field::text('Name or key contains', 'Only projects matching this text.'),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $projects = $this->listPages($run, $config, '/project/search', ['query' => $config['query'] ?? null, 'expand' => 'description,lead'], 'values', $this->limit($config, 50, 500));

        return ['projects' => array_map($this->shapeProject(...), $projects), 'count' => count($projects)];
    }
}
