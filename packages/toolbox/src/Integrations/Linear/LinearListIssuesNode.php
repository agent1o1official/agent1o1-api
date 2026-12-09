<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Issues', 'Lists issues, optionally narrowed by team, status, project, priority, labels or assignee.', ActionEffect::Read)]
class LinearListIssuesNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            ...$this->issueFilterFields(),
            'order_by' => Field::select('Sort by', ['updatedAt' => 'Recently updated', 'createdAt' => 'Recently created'], default: 'updatedAt'),
            'limit' => Field::integer('Max results', null, 10, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $orderBy = ($config['order_by'] ?? 'updatedAt') === 'createdAt' ? 'createdAt' : 'updatedAt';

        $issues = $this->listAll($run, $config, $this->issuesQuery($orderBy), ['filter' => $this->issueFilter($run, $config) ?: null], 'issues', $this->limit($config, 10));

        return ['issues' => array_map($this->shapeIssue(...), $issues), 'count' => count($issues)];
    }
}
