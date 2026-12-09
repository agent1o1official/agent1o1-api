<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Labels', 'Lists issue labels, for one team or all.', ActionEffect::Read)]
class LinearListLabelsNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'team' => Field::dynamic('Team', 'linear.teams', 'Only this team\'s labels (and the workspace\'s). Leave empty for every label.', 'Engineering'),
            'limit' => Field::integer('Max results', null, 100, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $teamId = $this->resolveId($run, $config, 'team', $config['team'] ?? null);

        $labels = $this->listAll(
            $run,
            $config,
            'query($filter: IssueLabelFilter, $first: Int, $after: String) { issueLabels(filter: $filter, first: $first, after: $after) { nodes { id name color description team { id key name } } pageInfo { hasNextPage endCursor } } }',
            ['filter' => $teamId === null ? null : ['or' => [['team' => ['id' => ['eq' => $teamId]]], ['team' => ['null' => true]]]]],
            'issueLabels',
            $this->limit($config, 100),
        );

        return ['labels' => array_map(fn (array $label): array => ['id' => $label['id'] ?? null, 'name' => $label['name'] ?? null, 'color' => $label['color'] ?? null, 'description' => $label['description'] ?? null, 'team' => data_get($label, 'team.name'), 'team_id' => data_get($label, 'team.id')], $labels), 'count' => count($labels)];
    }
}
