<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Pull Request Files', 'Lists the files a pull request changes, with their patches.', ActionEffect::Read)]
class GitHubListPullRequestFilesNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'pull_number' => Field::required(Field::integer('Pull request number', 'The number after # in the pull request\'s link.', null, 1)),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return ['files' => $this->get($run, "/repos/{$repo}/pulls/{$config['pull_number']}/files", $config, ['per_page' => $config['per_page'] ?? 30])];
    }
}
