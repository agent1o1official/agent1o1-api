<?php

namespace Agent1o1\Workflows\Engine;

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use Agent1o1\Workflows\Jobs\DispatchNextNodesJob;
use Agent1o1\Workflows\Models\NodeRun;
use Agent1o1\Workflows\Models\Run;
use Agent1o1\Workflows\Models\Workflow;

/**
 * The `subflow` node type: starts a child `runs` row against another
 * `Workflow` and pauses the parent node until the child settles, then
 * resumes (or fails) it. See docs/WORKFLOWS_PLAN.md's `SubWorkflowCoordinator`
 * entry.
 *
 * Resumption is event-driven (`Listeners\Workflows\ResumeParentOnChildRun{Completed,Failed}`
 * → `WorkflowRunner::resolveSubWorkflow()`), not polled: this works
 * identically whether the child settles synchronously (sync queue driver, in
 * tests) or much later via real queue workers.
 */
class SubWorkflowCoordinator
{
    public function __construct(
        private readonly StartWorkflowRunAction $startWorkflowRun,
        private readonly StepFailureHandler $failureHandler,
        private readonly RunCanceller $canceller,
    ) {}

    /**
     * @param  array{key: string, type: string, config?: array<string, mixed>}  $nodeDefinition
     */
    public function start(Run $run, NodeRun $nodeRun, array $nodeDefinition): void
    {
        $config = $nodeDefinition['config'] ?? [];
        // Scoped to the run's own workspace: `workflow_id` is plain config, and
        // an unscoped lookup would let one workspace run another's published
        // workflow, and read its output back through this node.
        $childWorkflow = Workflow::query()
            ->whereKey($config['workflow_id'] ?? null)
            ->where('workspace_id', $run->workspace_id)
            ->first();

        if ($childWorkflow === null || ! $childWorkflow->isPublished()) {
            $this->failImmediately($run, $nodeRun, 'The referenced sub-workflow does not exist or is not published.');

            return;
        }

        // The node was claimed `running` by `WorkflowRunner::executeStep()`;
        // a run cancelled since then must not start a child.
        if (! $this->isStillRunning($nodeRun)) {
            return;
        }

        // `config.input` arrives already templated against the run context:
        // see `WorkflowRunner::resolvedNodeDefinition()`.
        $this->startWorkflowRun->execute($childWorkflow, $config['input'] ?? [], parentNode: $nodeRun);

        // A cancellation that landed while the child was being created
        // looked for children before this one existed: stop it here, so it
        // doesn't run (and bill) for a node that has already settled.
        if (! $this->isStillRunning($nodeRun)) {
            $this->canceller->cancelChildRunsOfNode($nodeRun);
        }
    }

    public function resume(Run $childRun, NodeRun $nodeRun): void
    {
        // Idempotency: the listener fires once per child settle event, but a
        // child that was already resolved (e.g. a replayed event, or two
        // deliveries racing on separate workers) must not re-advance the
        // parent a second time. Claimed conditionally under a row lock.
        $run = $nodeRun->run;

        if ($childRun->status === RunStatus::Completed) {
            if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
                'status' => NodeRunStatus::Completed,
                'output' => $childRun->output,
                'finished_at' => now(),
            ])) {
                return;
            }

            DispatchNextNodesJob::afterSettling($run->id, $nodeRun->id);

            return;
        }

        if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'status' => NodeRunStatus::Failed,
            'error' => $childRun->error ?? 'Sub-workflow failed.',
            'finished_at' => now(),
        ])) {
            return;
        }

        $this->failureHandler->routeFailureOrFailRun($run, $nodeRun, $run->workflowVersion->graph);
    }

    private function failImmediately(Run $run, NodeRun $nodeRun, string $message): void
    {
        if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'status' => NodeRunStatus::Failed,
            'error' => $message,
            'finished_at' => now(),
        ])) {
            return;
        }

        $this->failureHandler->routeFailureOrFailRun($run, $nodeRun, $run->workflowVersion->graph);
    }

    /**
     * Read from the database, not the model in hand: a cancellation settles
     * the node from another process.
     *
     * @phpstan-impure
     */
    private function isStillRunning(NodeRun $nodeRun): bool
    {
        return NodeRun::query()
            ->whereKey($nodeRun->id)
            ->where('status', NodeRunStatus::Running)
            ->exists();
    }
}
