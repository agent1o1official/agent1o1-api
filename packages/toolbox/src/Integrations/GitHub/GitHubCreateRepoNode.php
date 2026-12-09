<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Repo', 'Creates a new repository for the authenticated user or an organization.', ActionEffect::Write)]
class GitHubCreateRepoNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'owner' => Field::dynamic('Organization', 'github.owners', 'Leave empty to create it under your own account.'),
            'name' => Field::required(Field::text('Name', null, 'my-new-repo')),
            'description' => Field::text('Description'),
            'private' => Field::boolean('Private'),
            'auto_init' => Field::boolean('Add a README', 'Initialise the repository with a first commit.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $endpoint = isset($config['owner']) ? "/orgs/{$config['owner']}/repos" : '/user/repos';

        $data = $this->post($run, $endpoint, $config, [
            'name' => $config['name'],
            'description' => $config['description'] ?? null,
            'private' => $config['private'] ?? false,
            'auto_init' => $config['auto_init'] ?? false,
        ]);

        return [
            'id' => $data['id'] ?? null,
            'full_name' => $data['full_name'] ?? null,
            'private' => $data['private'] ?? null,
            'url' => $data['html_url'] ?? null,
        ];
    }
}
