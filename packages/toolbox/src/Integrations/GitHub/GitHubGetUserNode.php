<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get User', 'Reads a GitHub person or organization. Leave the name empty for the connected account.', ActionEffect::Read)]
class GitHubGetUserNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'username' => Field::text('Username', 'Leave empty for the connected account.', 'octocat'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $username = trim((string) ($config['username'] ?? '')) ?: null;

        return $this->get($run, $username === null ? '/user' : '/users/'.rawurlencode($username), $config);
    }
}
