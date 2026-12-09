<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Merge Pull Request', 'Merges a pull request.', ActionEffect::External)]
class GitHubMergePullRequestNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'pull_number' => Field::required(Field::integer('Pull request number', 'The number after # in the pull request\'s link.', null, 1)),
            'merge_method' => Field::select('How to merge', ['merge' => 'Merge commit', 'squash' => 'Squash and merge', 'rebase' => 'Rebase and merge'], null, 'merge'),
            'commit_title' => Field::advanced(Field::text('Commit title', 'Leave empty for GitHub\'s default.')),
            'commit_message' => Field::advanced(Field::textarea('Commit message', 'Leave empty for GitHub\'s default.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->put($run, "/repos/{$repo}/pulls/{$config['pull_number']}/merge", $config, [
            'merge_method' => $config['merge_method'] ?? 'merge',
            'commit_title' => trim((string) ($config['commit_title'] ?? '')) ?: null,
            'commit_message' => trim((string) ($config['commit_message'] ?? '')) ?: null,
        ]);
    }
}
