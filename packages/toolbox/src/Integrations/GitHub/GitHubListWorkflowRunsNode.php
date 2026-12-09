<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Workflow Runs', 'Lists the GitHub Actions workflow runs of a repository, newest first.', ActionEffect::Read)]
#[Trigger('GitHub: Workflow run finished', 'Starts the flow when a GitHub Actions run finishes. Choose "Failed" to watch for failures.', itemsPath: 'runs', newestFirst: true)]
class GitHubListWorkflowRunsNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'branch' => Field::dynamic('Branch', 'github.branches', 'Only runs on this branch.', dependsOn: ['repo']),
            'status' => Field::select('Status', ['completed' => 'Finished', 'in_progress' => 'Running', 'queued' => 'Queued', 'failure' => 'Failed', 'success' => 'Succeeded'], 'A run that has finished, or only failed or succeeded ones.', 'completed'),
            'workflow' => Field::text('Workflow', 'Only this workflow, by file name or ID.', 'ci.yml'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $workflow = trim((string) ($config['workflow'] ?? ''));
        $path = $workflow === '' ? "/repos/{$repo}/actions/runs" : "/repos/{$repo}/actions/workflows/".rawurlencode($workflow).'/runs';

        $response = $this->get($run, $path, $config, [
            'branch' => trim((string) ($config['branch'] ?? '')) ?: null,
            'status' => ($config['status'] ?? 'completed') ?: null,
            'per_page' => $config['per_page'] ?? 30,
        ]);

        return ['runs' => $response['workflow_runs'] ?? [], 'total' => $response['total_count'] ?? 0];
    }

    /**
     * The item's stable id.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':'.($item['run_attempt'] ?? 1) : '';
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'per_page' => 100];
    }
}
