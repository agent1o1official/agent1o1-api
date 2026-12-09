<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Issues', 'Searches issue titles, descriptions and comments for some text.', ActionEffect::Read)]
class LinearSearchIssuesNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'term' => Field::required(Field::text('Search for', 'Words to look for in issues.', 'login bug')),
            'team' => Field::dynamic('Team', 'linear.teams', 'Only issues of this team. Leave empty for every team.', 'Engineering'),
            'limit' => Field::integer('Max results', null, 10, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $term = $this->requiredString($config, 'term', 'The search text');
        $teamId = $this->resolveId($run, $config, 'team', $config['team'] ?? null);

        $issues = $this->listAll(
            $run,
            $config,
            'query($term: String!, $filter: IssueFilter, $first: Int, $after: String) { searchIssues(term: $term, filter: $filter, first: $first, after: $after) { nodes { '.self::ISSUE_FIELDS.' } pageInfo { hasNextPage endCursor } } }',
            ['term' => $term, 'filter' => $teamId === null ? null : ['team' => ['id' => ['eq' => $teamId]]]],
            'searchIssues',
            $this->limit($config, 10),
        );

        return ['issues' => array_map($this->shapeIssue(...), $issues), 'count' => count($issues)];
    }
}
