<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Comment', 'Adds a comment to an issue or pull request.', ActionEffect::External)]
class GitHubCreateCommentNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'issue_number' => Field::required(Field::dynamic('Issue or pull request', 'github.issues', dependsOn: ['repo'], type: 'integer')),
            'body' => Field::required(Field::textarea('Comment', 'Markdown supported.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $data = $this->post($run, "/repos/{$this->repo($config)}/issues/{$config['issue_number']}/comments", $config, [
            'body' => $config['body'],
        ]);

        return [
            'id' => $data['id'] ?? null,
            'url' => $data['html_url'] ?? null,
        ];
    }
}
