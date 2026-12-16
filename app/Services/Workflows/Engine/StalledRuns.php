<?php

namespace App\Services\Workflows\Engine;

use App\Enums\NodeRunStatus;
use App\Enums\RunStatus;
use App\Enums\Workflows\FlowControlNodeType;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Jobs\Workflows\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Services\Workflows\WorkflowRunner;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Moves on workflow runs nothing is moving any more, because a queued job was
 * lost with Redis rather than with its worker: `LostJobRecovery` only hears
 * of a job the queue still knows. Such a run stayed `running` forever,
 * holding one of the workspace's concurrent-run slots.
 *
 * Every nudge is safe when the job wasn't lost after all: a step is claimed
 * by one worker only, and advancing a settled step again creates nothing new.
 *
 * Work left behind longer than `GIVE_UP_AFTER_HOURS` is not touched: someone
 * whose run stalled last week must not have its emails go out today.
 */
class StalledRuns
{
    public const int LOST_AFTER_MINUTES = 15;

    public const int GIVE_UP_AFTER_HOURS = 24;

    public function __construct(
        private readonly WorkflowRunner $runner,
        private readonly StepFailureHandler $failureHandler,
    ) {}

    public function recover(): void
    {
        $this->queueUnstartedSteps();
        $this->advanceSettledSteps();
        $this->resumeParents();
        $this->nudgeIdleRuns();
    }

    private function queueUnstartedSteps(): void
    {
        $this->steps()->where('status', NodeRunStatus::Pending)->each(fn (NodeRun $nodeRun) => rescue(function () use ($nodeRun): void {
            if (! $this->isLost($nodeRun->updated_at->addSeconds(StepFailureHandler::longestBackoffSeconds($nodeRun)))) {
                return;
            }

            $nodeRun->touch();
            ExecuteNodeJob::dispatch($nodeRun->id);
        }));
    }

    private function advanceSettledSteps(): void
    {
        $this->steps()->where('pending_advance', true)->each(fn (NodeRun $nodeRun) => rescue(function () use ($nodeRun): void {
            $delay = $nodeRun->type === 'delay' ? (int) ($nodeRun->output['seconds'] ?? 0) : 0;

            if (! $this->isLost(max($nodeRun->updated_at, $nodeRun->finished_at?->addSeconds($delay) ?? $nodeRun->updated_at))) {
                return;
            }

            $this->settle($nodeRun->run, $nodeRun);
        }));
    }

    /**
     * Loop and sub-workflow steps whose child runs finished while the job to
     * tell them was lost.
     */
    private function resumeParents(): void
    {
        $this->steps()
            ->where('status', NodeRunStatus::Running)
            ->whereIn('type', [FlowControlNodeType::Loop->value, FlowControlNodeType::SubWorkflow->value])
            ->whereHas('childRuns')
            ->whereDoesntHave('childRuns', fn (Builder $runs) => $runs->whereIn('status', RunStatus::inFlight()))
            ->each(fn (NodeRun $nodeRun) => rescue(function () use ($nodeRun): void {
                $children = $nodeRun->childRuns()->whereIn('status', [RunStatus::Completed, RunStatus::Failed])->orderBy('finished_at')->get();
                $told = ($nodeRun->state['results'] ?? []) + ($nodeRun->state['errors'] ?? []);

                if ($children->isEmpty() || ! $this->isLost(max($nodeRun->updated_at, $children->last()->finished_at ?? $nodeRun->updated_at))) {
                    return;
                }

                // A retried sub-workflow step has one child per attempt: only
                // the latest is its answer.
                $untold = $nodeRun->type === FlowControlNodeType::Loop->value
                    ? $children->reject(fn (Run $child): bool => array_key_exists((int) $child->loop_index, $told))
                    : $children->sortBy('created_at')->take(-1);

                $untold->each(fn (Run $child) => $this->runner->resolveSubWorkflow($child));
            }));
    }

    /**
     * Runs with nothing going on at all: never begun, or left between one
     * step settling and the next being made.
     */
    private function nudgeIdleRuns(): void
    {
        Run::query()
            ->workflowRuns()
            ->where('status', RunStatus::Running)
            ->whereNotNull('workflow_version_id')
            ->whereBetween('started_at', [now()->subHours(self::GIVE_UP_AFTER_HOURS), now()->subMinutes(self::LOST_AFTER_MINUTES)])
            ->whereDoesntHave('nodeRuns', fn (Builder $steps) => $steps
                ->whereIn('status', NodeRunStatus::inFlight())
                ->orWhere('pending_advance', true)
                ->orWhere('updated_at', '>', now()->subMinutes(self::LOST_AFTER_MINUTES)))
            ->each(fn (Run $run) => rescue(function () use ($run): void {
                $settled = $run->nodeRuns()->whereIn('status', [NodeRunStatus::Completed, NodeRunStatus::Failed])->oldest()->orderBy('id')->get();
                $graph = $run->workflowVersion->graph;

                $fatal = $run->retried_from_run_id !== null ? null : $settled->first(fn (NodeRun $nodeRun): bool => $nodeRun->status === NodeRunStatus::Failed
                    && ! StepFailureHandler::handlesError($graph, $nodeRun->key)
                    && ! StepFailureHandler::carriesOn($graph, $nodeRun->key));

                if ($fatal !== null) {
                    $this->failureHandler->failRun($run, $fatal->error ?? 'Node failed.');

                    return;
                }

                // All flagged before any is advanced, so the first can't
                // judge the run finished while the rest still owe their
                // successors.
                $run->nodeRuns()->whereKey($settled->modelKeys())->update(['pending_advance' => true]);
                DispatchNextNodesJob::dispatch($run->id);

                foreach ($settled as $nodeRun) {
                    DispatchNextNodesJob::dispatch($run->id, $nodeRun->id);
                }
            }));
    }

    private function settle(Run $run, NodeRun $nodeRun): void
    {
        if ($nodeRun->status === NodeRunStatus::Failed && $run->retried_from_run_id === null) {
            $this->failureHandler->routeFailureOrFailRun($run, $nodeRun, $run->workflowVersion->graph);

            return;
        }

        DispatchNextNodesJob::afterSettling($run->id, $nodeRun->id);
    }

    /**
     * Steps of workflow runs still going that nothing has touched for a while.
     *
     * @return Builder<NodeRun>
     */
    private function steps(): Builder
    {
        return NodeRun::query()
            ->with('run.workflowVersion')
            ->where('updated_at', '<', now()->subMinutes(self::LOST_AFTER_MINUTES))
            ->whereHas('run', fn (Builder $runs) => $runs->where('status', RunStatus::Running)->whereNotNull('workflow_version_id'));
    }

    /**
     * Whether something due at this moment was lost, and recently enough to
     * still be wanted.
     */
    private function isLost(CarbonInterface $dueAt): bool
    {
        return $dueAt->isBefore(now()->subMinutes(self::LOST_AFTER_MINUTES)) && $dueAt->isAfter(now()->subHours(self::GIVE_UP_AFTER_HOURS));
    }
}
