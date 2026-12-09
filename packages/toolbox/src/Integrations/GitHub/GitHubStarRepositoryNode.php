<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Star Repository', 'Stars a repository for the connected account.', ActionEffect::Write)]
class GitHubStarRepositoryNode extends AbstractGitHubNode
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

        $this->put($run, "/user/starred/{$repo}", $config);

        return ['starred' => true, 'repo' => $repo];
    }
}
