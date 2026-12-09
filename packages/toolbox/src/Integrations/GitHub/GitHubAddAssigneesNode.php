<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Assignees', 'Assigns people to an issue or pull request.', ActionEffect::External)]
class GitHubAddAssigneesNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'issue_number' => Field::required(Field::dynamic('Issue or pull request', 'github.issues', dependsOn: ['repo'], type: 'integer')),
            'assignees' => Field::required(Field::dynamic('Assignees', 'github.assignees', dependsOn: ['repo'], multiple: true, type: 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->post($run, "/repos/{$repo}/issues/{$config['issue_number']}/assignees", $config, ['assignees' => array_values(array_filter((array) $config['assignees']))]);
    }
}
