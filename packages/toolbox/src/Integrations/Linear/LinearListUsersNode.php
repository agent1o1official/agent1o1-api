<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Users', 'Lists the people of the workspace, with their emails.', ActionEffect::Read)]
class LinearListUsersNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::text('Name or email contains', 'Only people matching this text.'),
            'include_inactive' => Field::boolean('Include people who left'),
            'limit' => Field::integer('Max results', null, 50, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filter = array_filter([
            'active' => ($config['include_inactive'] ?? false) === true ? null : ['eq' => true],
            'or' => filled($config['query'] ?? null) ? [['name' => ['containsIgnoreCase' => (string) $config['query']]], ['email' => ['containsIgnoreCase' => (string) $config['query']]]] : null,
        ], fn (mixed $value): bool => $value !== null);

        $users = $this->listAll(
            $run,
            $config,
            'query($filter: UserFilter, $first: Int, $after: String) { users(filter: $filter, first: $first, after: $after) { nodes { id name displayName email active admin url } pageInfo { hasNextPage endCursor } } }',
            ['filter' => $filter ?: null],
            'users',
            $this->limit($config, 50),
        );

        return ['users' => array_map($this->shapeUser(...), $users), 'count' => count($users)];
    }
}
