<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Re-run Workflow Run', 'Runs a finished workflow run again.', ActionEffect::External)]
class GitHubRerunWorkflowRunNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'run_id' => Field::required(Field::integer('Run ID', 'The "id" of the run, from List Workflow Runs.', null, 1)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->post($run, "/repos/{$repo}/actions/runs/{$config['run_id']}/rerun", $config);

        return ['rerun' => true, 'run_id' => $config['run_id']];
    }
}
