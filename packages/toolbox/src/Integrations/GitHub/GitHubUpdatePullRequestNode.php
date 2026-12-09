<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Pull Request', 'Edits a pull request: its title, text, state or base branch. Fields you leave empty stay as they are.', ActionEffect::Write)]
class GitHubUpdatePullRequestNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'pull_number' => Field::required(Field::integer('Pull request number', 'The number after # in the pull request\'s link.', null, 1)),
            'title' => Field::text('Title', 'Leave empty to keep it.'),
            'body' => Field::textarea('Description', 'Markdown supported. Leave empty to keep it.'),
            'state' => Field::select('State', ['open' => 'Open', 'closed' => 'Closed'], 'Leave empty to keep it.'),
            'base' => Field::dynamic('Base branch', 'github.branches', 'Leave empty to keep it.', dependsOn: ['repo']),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $changes = array_filter([
            'title' => trim((string) ($config['title'] ?? '')) ?: null,
            'body' => trim((string) ($config['body'] ?? '')) ?: null,
            'state' => trim((string) ($config['state'] ?? '')) ?: null,
            'base' => trim((string) ($config['base'] ?? '')) ?: null,
        ], fn ($value) => $value !== null);

        if ($changes === []) {
            throw new InvalidArgumentException('GitHub: choose at least one field to change.');
        }

        return $this->patch($run, "/repos/{$repo}/pulls/{$config['pull_number']}", $config, $changes);
    }
}
