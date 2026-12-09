<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Merged Pull Requests', 'Lists the pull requests that were merged lately.', ActionEffect::Read)]
#[Trigger('GitHub: Pull request merged', 'Starts the flow when a pull request is merged.', itemsPath: 'pull_requests', newestFirst: true)]
class GitHubListMergedPullRequestsNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return ['pull_requests' => $this->get($run, "/repos/{$repo}/pulls", $config, ['state' => 'closed', 'sort' => 'updated', 'direction' => 'desc', 'per_page' => $config['per_page'] ?? 30])];
    }

    /**
     * The item's stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['number'] ?? '');
    }

    /**
     * Merged pull requests only: closed without merging does not count.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['pull_requests'] ?? []),
            fn (mixed $item): bool => is_array($item) && filled($item['merged_at'] ?? null),
        ));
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
