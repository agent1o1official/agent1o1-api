<?php

namespace App\Nodes\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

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

    public function execute(Run $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->post($run, "/repos/{$repo}/actions/runs/{$config['run_id']}/rerun", $config);

        return ['rerun' => true, 'run_id' => $config['run_id']];
    }
}
