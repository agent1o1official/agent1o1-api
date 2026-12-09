<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Initiatives', 'Lists initiatives, optionally by name or status, with the projects each holds.', ActionEffect::Read)]
class LinearListInitiativesNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::text('Name contains', 'Only initiatives whose name has this text.'),
            'status' => Field::select('Status', ['Planned' => 'Planned', 'Active' => 'Active', 'Completed' => 'Completed'], 'Only initiatives with this status.'),
            'limit' => Field::integer('Max results', null, 25, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filter = filled($config['query'] ?? null) ? ['name' => ['containsIgnoreCase' => (string) $config['query']]] : null;

        $initiatives = $this->listAll(
            $run,
            $config,
            'query($filter: InitiativeFilter, $first: Int, $after: String) { initiatives(filter: $filter, first: $first, after: $after) { nodes { '.self::INITIATIVE_FIELDS.' } pageInfo { hasNextPage endCursor } } }',
            ['filter' => $filter],
            'initiatives',
            $this->limit($config, 25),
        );

        $initiatives = array_map($this->shapeInitiative(...), $initiatives);

        if (filled($config['status'] ?? null)) {
            $initiatives = array_values(array_filter($initiatives, fn (array $initiative): bool => strcasecmp((string) $initiative['status'], (string) $config['status']) === 0));
        }

        return ['initiatives' => $initiatives, 'count' => count($initiatives)];
    }
}
