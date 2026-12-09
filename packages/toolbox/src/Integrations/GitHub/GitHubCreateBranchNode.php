<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Branch', 'Creates a branch from another branch.', ActionEffect::Write)]
class GitHubCreateBranchNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'name' => Field::required(Field::text('New branch name', null, 'feature/login')),
            'from' => Field::dynamic('Create from', 'github.branches', 'Defaults to the default branch.', dependsOn: ['repo']),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $from = trim((string) ($config['from'] ?? '')) ?: null ?? $this->get($run, "/repos/{$repo}", $config)['default_branch'];
        $base = $this->get($run, "/repos/{$repo}/git/ref/heads/".$this->segment((string) $from), $config);

        $ref = $this->post($run, "/repos/{$repo}/git/refs", $config, [
            'ref' => 'refs/heads/'.trim((string) $config['name']),
            'sha' => $base['object']['sha'],
        ]);

        return ['name' => trim((string) $config['name']), 'sha' => $ref['object']['sha'] ?? $base['object']['sha'], 'from' => $from];
    }
}
