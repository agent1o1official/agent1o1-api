<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Teams', 'Lists the teams of the workspace, with their keys.', ActionEffect::Read)]
class LinearListTeamsNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $teams = $this->listAll($run, $config, 'query($first: Int, $after: String) { teams(first: $first, after: $after) { nodes { id key name description private } pageInfo { hasNextPage endCursor } } }', [], 'teams', $this->limit($config, 50));

        return ['teams' => array_map(fn (array $team): array => ['id' => $team['id'] ?? null, 'key' => $team['key'] ?? null, 'name' => $team['name'] ?? null, 'description' => $team['description'] ?? null, 'private' => $team['private'] ?? null], $teams), 'count' => count($teams)];
    }
}
