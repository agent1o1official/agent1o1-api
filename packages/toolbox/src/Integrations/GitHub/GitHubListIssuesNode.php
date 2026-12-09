<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Issues', 'Lists issues in a repository.', ActionEffect::Read)]
#[Trigger('GitHub: New issue', 'Starts the flow when a new issue is opened in the repository.', itemsPath: 'issues', newestFirst: true)]
class GitHubListIssuesNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'state' => Field::select('State', ['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'], default: 'open'),
            'labels' => Field::dynamic('Only with labels', 'github.labels', 'Only issues that have all of these labels.', dependsOn: ['repo'], multiple: true, type: 'array'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['issues' => $this->get($run, "/repos/{$this->repo($config)}/issues", $config, [
            'state' => $config['state'] ?? 'open',
            'labels' => implode(',', array_filter((array) ($config['labels'] ?? []))) ?: null,
            'per_page' => $config['per_page'] ?? 30,
        ])];
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'per_page' => 100];
    }

    /**
     * Issues only: GitHub's issues list also holds every pull request (they
     * carry a `pull_request` key), which have a trigger of their own.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['issues'] ?? []),
            fn (mixed $issue): bool => is_array($issue) && ! isset($issue['pull_request']),
        ));
    }
}
