<?php

namespace App\Nodes\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Star Repository', 'Stars a repository for the connected account.', ActionEffect::Write)]
class GitHubStarRepositoryNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->put($run, "/user/starred/{$repo}", $config);

        return ['starred' => true, 'repo' => $repo];
    }
}
