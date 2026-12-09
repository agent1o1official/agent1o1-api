<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Closed Issues', 'Lists the issues that were closed lately.', ActionEffect::Read)]
#[Trigger('GitHub: Issue closed', 'Starts the flow when an issue is closed.', itemsPath: 'issues', newestFirst: true)]
class GitHubListClosedIssuesNode extends AbstractGitHubNode implements SupportsTriggerMode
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

        return ['issues' => $this->get($run, "/repos/{$repo}/issues", $config, ['state' => 'closed', 'sort' => 'updated', 'direction' => 'desc', 'per_page' => $config['per_page'] ?? 30])];
    }

    /**
     * The item's stable id.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['number']) ? $item['number'].':'.($item['closed_at'] ?? '') : '';
    }

    /**
     * Issues only, not pull requests.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['issues'] ?? []),
            fn (mixed $item): bool => is_array($item) && ! isset($item['pull_request']) && filled($item['closed_at'] ?? null),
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
