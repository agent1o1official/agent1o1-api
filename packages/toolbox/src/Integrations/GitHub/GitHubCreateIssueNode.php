<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Issue', 'Creates a new issue in a repository.', ActionEffect::External)]
class GitHubCreateIssueNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'title' => Field::required(Field::text('Title')),
            'body' => Field::textarea('Description', 'Markdown supported.'),
            'labels' => Field::dynamic('Labels', 'github.labels', dependsOn: ['repo'], multiple: true, type: 'array'),
            'assignees' => Field::dynamic('Assignees', 'github.assignees', dependsOn: ['repo'], multiple: true, type: 'array'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $data = $this->post($run, "/repos/{$this->repo($config)}/issues", $config, [
            'title' => $config['title'],
            'body' => $config['body'] ?? '',
            'labels' => $config['labels'] ?? [],
            'assignees' => $config['assignees'] ?? [],
        ]);

        return [
            'id' => $data['id'] ?? null,
            'number' => $data['number'] ?? null,
            'title' => $data['title'] ?? null,
            'url' => $data['html_url'] ?? null,
        ];
    }
}
