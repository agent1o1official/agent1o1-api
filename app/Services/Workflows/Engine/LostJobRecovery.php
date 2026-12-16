<?php

namespace App\Services\Workflows\Engine;

use App\Enums\NodeRunStatus;
use App\Enums\Workflows\FlowControlNodeType;
use App\Exceptions\WorkflowJobLostException;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Jobs\Workflows\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;

/**
 * Settles what a lost workflow job left behind. A worker killed mid-job
 * (out of memory, a server restart, a deploy past its stop timeout) leaves
 * the job reserved in Redis; after `retry_after` the queue hands it back,
 * and with the supervisors' single try it is failed without running again.
 * Before this, nothing noticed: the step's run stayed `running` forever,
 * still holding one of the workspace's concurrent-run slots.
 *
 * Every action here is safe to repeat: a step is claimed `pending` to
 * `running` by one worker only, successor rows are unique per run and key,
 * and advancing a settled step twice creates nothing new.
 */
class LostJobRecovery
{
    public function __construct(private readonly StepFailureHandler $failureHandler) {}

    /**
     * An `ExecuteNodeJob` never finished: carry its step on from wherever the
     * job stopped.
     */
    public function afterLostStep(string $nodeRunId, bool $lostBefore = false, bool $pastBreakpoint = false): void
    {
        $nodeRun = NodeRun::find($nodeRunId);
        $run = $nodeRun?->run;

        if ($nodeRun === null || $run === null || $run->status->isTerminal()) {
            return;
        }

        $graph = $run->workflowVersion->graph;
        $definition = collect($graph['nodes'])->firstWhere('key', $nodeRun->key) ?? ['key' => $nodeRun->key, 'type' => $nodeRun->type, 'config' => []];

        match ($nodeRun->status) {
            // Lost before it was claimed: run it again (the claim makes a
            // duplicate job a no-op), but only once. A step that can't even
            // begin would otherwise be queued for ever.
            NodeRunStatus::Pending => $lostBefore
                ? $this->failUnstartedStep($run, $nodeRun, $definition, $graph)
                : $this->queueAgain($nodeRun, $pastBreakpoint),
            NodeRunStatus::Running => $this->failInterruptedStep($run, $nodeRun, $definition, $graph),
            // Finished, but the job that queues its successors may never
            // have run.
            NodeRunStatus::Completed => DispatchNextNodesJob::afterSettling($run->id, $nodeRun->id),
            // Failed, but its error route (or the run's failure) may never
            // have happened.
            NodeRunStatus::Failed => $this->failureHandler->routeFailureOrFailRun($run, $nodeRun, $graph),
            default => null,
        };
    }

    /**
     * A `DispatchNextNodesJob` never finished. It is queued once more, since
     * the loss was most likely the worker's and not the traversal's; if that
     * one is lost too, the run is failed rather than left in flight.
     */
    public function afterLostAdvance(DispatchNextNodesJob $job): void
    {
        $run = Run::find($job->runId);

        if ($run === null || $run->status->isTerminal()) {
            return;
        }

        if (! $job->afterLoss) {
            $again = new DispatchNextNodesJob($job->runId, $job->settledNodeRunId);
            $again->afterLoss = true;

            dispatch($again);

            return;
        }

        $this->failureHandler->failRun($run, WorkflowJobLostException::run()->getMessage());
    }

    private function queueAgain(NodeRun $nodeRun, bool $pastBreakpoint): void
    {
        $again = new ExecuteNodeJob($nodeRun->id, $pastBreakpoint);
        $again->afterLoss = true;

        dispatch($again);
    }

    /**
     * @param  array{key: string, type: string, config: array<string, mixed>}  $definition
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function failUnstartedStep(Run $run, NodeRun $nodeRun, array $definition, array $graph): void
    {
        if ($nodeRun->transitionFrom([NodeRunStatus::Pending], ['status' => NodeRunStatus::Running, 'started_at' => now()])) {
            $this->failureHandler->handle($run, $nodeRun, $definition, $graph, WorkflowJobLostException::step());
        }
    }

    /**
     * The step was mid-way when its worker stopped, so it is failed through
     * the usual policy: retried if it has attempts left, otherwise routed
     * down its error edge or failing the run. A loop or sub-workflow step
     * whose children have started is left alone: those children resume it.
     *
     * @param  array{key: string, type: string, config: array<string, mixed>}  $definition
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function failInterruptedStep(Run $run, NodeRun $nodeRun, array $definition, array $graph): void
    {
        $startsChildren = in_array($nodeRun->type, [FlowControlNodeType::Loop->value, FlowControlNodeType::SubWorkflow->value], true);

        if ($startsChildren && Run::query()->where('parent_node_id', $nodeRun->id)->exists()) {
            return;
        }

        $this->failureHandler->handle($run, $nodeRun, $definition, $graph, WorkflowJobLostException::step());
    }
}
