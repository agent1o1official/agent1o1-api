<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Run Workflow', 'Starts a GitHub Actions workflow that has a workflow_dispatch trigger.', ActionEffect::External)]
class GitHubDispatchWorkflowNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'workflow' => Field::required(Field::text('Workflow', 'The workflow file name or its ID.', 'deploy.yml')),
            'ref' => Field::required(Field::dynamic('Branch or tag', 'github.branches', 'The ref the workflow runs on.', dependsOn: ['repo'])),
            'inputs' => Field::keyValue('Inputs', 'Values for the workflow’s inputs.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->post($run, "/repos/{$repo}/actions/workflows/".rawurlencode((string) $config['workflow']).'/dispatches', $config, array_filter([
            'ref' => $config['ref'],
            'inputs' => ((array) ($config['inputs'] ?? [])) ?: null,
        ], fn ($value) => $value !== null));

        return ['dispatched' => true, 'workflow' => $config['workflow'], 'ref' => $config['ref']];
    }
}
