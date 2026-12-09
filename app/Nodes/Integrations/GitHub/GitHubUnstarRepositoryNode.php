<?php

namespace App\Nodes\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Enums\Agents\ActionEffect;

#[Node('Unstar Repository', 'Removes the connected account’s star from a repository.', ActionEffect::Write)]
class GitHubUnstarRepositoryNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->delete($run, "/user/starred/{$repo}", $config);

        return ['starred' => false, 'repo' => $repo];
    }
}
