<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Priorities', 'Lists the priorities issues can have.', ActionEffect::Read)]
class JiraListPrioritiesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $priorities = $this->listPages($run, $config, '/priority/search', [], 'values', 100);

        return ['priorities' => array_map(fn (array $priority): array => ['id' => $priority['id'] ?? null, 'name' => $priority['name'] ?? null, 'description' => $priority['description'] ?? null], $priorities), 'count' => count($priorities)];
    }
}
