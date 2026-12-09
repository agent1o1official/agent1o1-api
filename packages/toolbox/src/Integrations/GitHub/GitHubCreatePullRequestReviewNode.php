<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Review Pull Request', 'Approves a pull request, asks for changes, or leaves a review comment.', ActionEffect::External)]
class GitHubCreatePullRequestReviewNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'pull_number' => Field::required(Field::integer('Pull request number', 'The number after # in the pull request\'s link.', null, 1)),
            'event' => Field::required(Field::select('Review', ['APPROVE' => 'Approve', 'REQUEST_CHANGES' => 'Request changes', 'COMMENT' => 'Comment only'], null, 'COMMENT')),
            'body' => Field::textarea('Comment', 'Markdown supported. Needed to request changes or comment only.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $body = trim((string) ($config['body'] ?? '')) ?: null;

        if (in_array($config['event'], ['REQUEST_CHANGES', 'COMMENT'], true) && $body === null) {
            throw new InvalidArgumentException('GitHub: write a comment to request changes or comment only.');
        }

        return $this->post($run, "/repos/{$repo}/pulls/{$config['pull_number']}/reviews", $config, ['event' => $config['event'], 'body' => $body]);
    }
}
