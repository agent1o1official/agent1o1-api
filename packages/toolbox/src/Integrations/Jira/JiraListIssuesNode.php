<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('List Issues', 'Lists issues chosen by fields, a JQL query or a saved filter.', ActionEffect::Read)]
class JiraListIssuesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            ...$this->issueFilterFields(),
            'order_by' => Field::select('Sort by', ['updated DESC' => 'Recently updated', 'created DESC' => 'Recently created', 'priority DESC' => 'Highest priority', 'key ASC' => 'Issue key'], default: 'updated DESC'),
            'limit' => Field::integer('Max results', null, 10, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $where = $this->filterJql($run, $config);

        if ($where === '') {
            throw new InvalidArgumentException('Choose a project or another filter: Jira does not search every issue at once.');
        }

        $order = in_array((string) ($config['order_by'] ?? ''), ['updated DESC', 'created DESC', 'priority DESC', 'key ASC'], true) ? (string) $config['order_by'] : 'updated DESC';
        $issues = $this->searchIssues($run, $config, "{$where} ORDER BY {$order}", $this->limit($config, 10, 500));

        return ['issues' => $issues, 'count' => count($issues)];
    }
}
