<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Repos', 'Lists repositories for the authenticated user or an organization.', ActionEffect::Read)]
#[Trigger('GitHub: New repository', 'Starts the flow when a repository is created on your account, or in the chosen organization.', itemsPath: 'repos', pollMinutes: 15, newestFirst: true)]
class GitHubListReposNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'owner' => Field::dynamic('Organization', 'github.owners', 'Leave empty to list your own repositories.'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $endpoint = isset($config['owner']) ? "/orgs/{$config['owner']}/repos" : '/user/repos';

        return ['repos' => $this->get($run, $endpoint, $config, ['per_page' => $config['per_page'] ?? 30, 'sort' => $config['sort'] ?? null, 'direction' => $config['direction'] ?? null])];
    }

    /**
     * Newest first, and a wide page. GitHub has no webhook for an account's
     * new repositories, so this one checks on a timer.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'sort' => 'created', 'direction' => 'desc', 'per_page' => 100];
    }
}
