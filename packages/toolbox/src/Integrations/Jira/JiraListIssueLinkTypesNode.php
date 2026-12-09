<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Issue Link Types', 'Lists the ways issues can be linked (Blocks, Duplicate, Relates...).', ActionEffect::Read)]
class JiraListIssueLinkTypesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $types = array_values(array_filter((array) ($this->request($run, $config, 'GET', '/issueLinkType')['issueLinkTypes'] ?? []), 'is_array'));

        return ['link_types' => array_map(fn (array $type): array => ['id' => $type['id'] ?? null, 'name' => $type['name'] ?? null, 'inward' => $type['inward'] ?? null, 'outward' => $type['outward'] ?? null], $types), 'count' => count($types)];
    }
}
