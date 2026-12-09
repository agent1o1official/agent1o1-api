<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Saved Filters', 'Lists the saved filters the account can use, with their JQL.', ActionEffect::Read)]
class JiraListFiltersNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'query' => Field::text('Name contains', 'Only filters whose name has this text.'),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filters = $this->listPages($run, $config, '/filter/search', ['filterName' => $config['query'] ?? null, 'expand' => 'jql'], 'values', $this->limit($config, 50, 500));

        return ['filters' => array_map(fn (array $filter): array => ['id' => $filter['id'] ?? null, 'name' => $filter['name'] ?? null, 'jql' => $filter['jql'] ?? null, 'owner' => data_get($filter, 'owner.displayName'), 'description' => $filter['description'] ?? null], $filters), 'count' => count($filters)];
    }
}
