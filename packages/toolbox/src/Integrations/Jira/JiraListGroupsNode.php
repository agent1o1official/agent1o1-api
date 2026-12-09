<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Groups', 'Lists the user groups of the Jira site.', ActionEffect::Read)]
class JiraListGroupsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'query' => Field::text('Name contains', 'Only groups whose name has this text.'),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $groups = $this->listPages($run, $config, '/group/bulk', ['query' => $config['query'] ?? null], 'values', $this->limit($config, 50, 500));

        return ['groups' => array_map(fn (array $group): array => ['id' => $group['groupId'] ?? null, 'name' => $group['name'] ?? null], $groups), 'count' => count($groups)];
    }
}
