<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Branch', 'Deletes a branch.', ActionEffect::Destructive)]
class GitHubDeleteBranchNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'branch' => Field::required(Field::dynamic('Branch', 'github.branches', dependsOn: ['repo'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->delete($run, "/repos/{$repo}/git/refs/heads/".$this->segment((string) $config['branch']), $config);

        return ['deleted' => true, 'branch' => $config['branch']];
    }
}
