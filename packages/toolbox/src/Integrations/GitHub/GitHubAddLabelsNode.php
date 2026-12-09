<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Labels', 'Adds labels to an issue or pull request.', ActionEffect::Write)]
class GitHubAddLabelsNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'issue_number' => Field::required(Field::dynamic('Issue or pull request', 'github.issues', dependsOn: ['repo'], type: 'integer')),
            'labels' => Field::required(Field::dynamic('Labels', 'github.labels', dependsOn: ['repo'], multiple: true, type: 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return ['labels' => $this->post($run, "/repos/{$repo}/issues/{$config['issue_number']}/labels", $config, ['labels' => array_values(array_filter((array) $config['labels']))])];
    }
}
