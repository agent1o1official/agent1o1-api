<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Project Updates', 'Lists the status updates (health reports) posted on projects, newest first.', ActionEffect::Read)]
class LinearListStatusUpdatesNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'project' => Field::dynamic('Project', 'linear.projects', 'Only updates of this project. Leave empty for every project.', 'Website relaunch'),
            'updated_within_days' => Field::integer('Posted within (days)', 'Only updates from this recently. Leave empty for all.', null, 1, 3650),
            'limit' => Field::integer('Max results', null, 25, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $projectId = $this->resolveId($run, $config, 'project', $config['project'] ?? null);

        $filter = array_filter([
            'project' => $projectId === null ? null : ['id' => ['eq' => $projectId]],
            'createdAt' => filled($config['updated_within_days'] ?? null) ? ['gte' => now()->subDays((int) $config['updated_within_days'])->toIso8601String()] : null,
        ], fn (mixed $value): bool => $value !== null);

        $updates = $this->listAll(
            $run,
            $config,
            'query($filter: ProjectUpdateFilter, $first: Int, $after: String) { projectUpdates(filter: $filter, first: $first, after: $after) { nodes { '.self::STATUS_UPDATE_FIELDS.' } pageInfo { hasNextPage endCursor } } }',
            ['filter' => $filter ?: null],
            'projectUpdates',
            $this->limit($config, 25),
        );

        return ['updates' => array_map($this->shapeStatusUpdate(...), $updates), 'count' => count($updates)];
    }
}
