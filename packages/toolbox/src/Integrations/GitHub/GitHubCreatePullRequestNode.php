<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Pull Request', 'Creates a new pull request in a repository.', ActionEffect::External)]
class GitHubCreatePullRequestNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'title' => Field::required(Field::text('Title')),
            'head' => Field::required(Field::dynamic('From branch', 'github.branches', 'The branch with your changes.', 'feature/my-change', dependsOn: ['repo'])),
            'base' => Field::required(Field::dynamic('Into branch', 'github.branches', 'The branch to merge into.', 'main', dependsOn: ['repo'])),
            'body' => Field::textarea('Description', 'Markdown supported.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $data = $this->post($run, "/repos/{$this->repo($config)}/pulls", $config, [
            'title' => $config['title'],
            'head' => $config['head'],
            'base' => $config['base'],
            'body' => $config['body'] ?? '',
        ]);

        return [
            'id' => $data['id'] ?? null,
            'number' => $data['number'] ?? null,
            'title' => $data['title'] ?? null,
            'url' => $data['html_url'] ?? null,
        ];
    }
}
