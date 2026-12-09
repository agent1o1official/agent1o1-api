<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Request Reviewers', 'Asks people to review a pull request.', ActionEffect::External)]
class GitHubRequestReviewersNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'pull_number' => Field::required(Field::integer('Pull request number', 'The number after # in the pull request\'s link.', null, 1)),
            'reviewers' => Field::required(Field::dynamic('Reviewers', 'github.assignees', 'People who can review in this repository.', dependsOn: ['repo'], multiple: true, type: 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->post($run, "/repos/{$repo}/pulls/{$config['pull_number']}/requested_reviewers", $config, ['reviewers' => array_values(array_filter((array) $config['reviewers']))]);
    }
}
