<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Fork Repository', 'Forks a repository to the connected account or an organization.', ActionEffect::Write)]
class GitHubForkRepositoryNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'organization' => Field::text('Organization', 'Leave empty to fork to your own account.', 'acme'),
            'name' => Field::text('Name of the fork', 'Defaults to the original name.'),
            'default_branch_only' => Field::boolean('Copy only the default branch'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->post($run, "/repos/{$repo}/forks", $config, [
            'organization' => trim((string) ($config['organization'] ?? '')) ?: null,
            'name' => trim((string) ($config['name'] ?? '')) ?: null,
            'default_branch_only' => ($config['default_branch_only'] ?? false) ? true : null,
        ]);
    }
}
