<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Commits', 'Lists commits in a repository.', ActionEffect::Read)]
#[Trigger('GitHub: New commit', 'Starts the flow when a commit is pushed to a branch (the default branch unless one is chosen).', itemsPath: 'commits', newestFirst: true)]
class GitHubListCommitsNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'sha' => Field::dynamic('Branch', 'github.branches', 'Defaults to the default branch.', dependsOn: ['repo']),
            'path' => Field::advanced(Field::text('Path', 'Only commits touching this file or folder.', 'src/')),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['commits' => $this->get($run, "/repos/{$this->repo($config)}/commits", $config, [
            'sha' => $config['sha'] ?? null,
            'path' => $config['path'] ?? null,
            'per_page' => $config['per_page'] ?? 30,
        ])];
    }

    /**
     * A commit's SHA is its id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['sha'] ?? '');
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'per_page' => 100];
    }
}
