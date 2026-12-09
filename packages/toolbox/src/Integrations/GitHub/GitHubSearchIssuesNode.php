<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Issues and Pull Requests', 'Searches issues and pull requests with GitHub’s search syntax.', ActionEffect::Read)]
class GitHubSearchIssuesNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Search', 'GitHub search syntax, e.g. repo:acme/widgets is:open label:bug.', 'repo:acme/widgets is:open label:bug')),
            'sort' => Field::select('Sort by', ['best-match' => 'Best match', 'created' => 'Newest', 'updated' => 'Recently updated', 'comments' => 'Most comments'], null, 'best-match'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = $this->get($run, '/search/issues', $config, [
            'q' => $config['query'],
            'sort' => ($config['sort'] ?? 'best-match') === 'best-match' ? null : $config['sort'],
            'per_page' => $config['per_page'] ?? 30,
        ]);

        return ['total' => $result['total_count'] ?? 0, 'items' => $result['items'] ?? []];
    }
}
