<?php

namespace Agent1o1\Workflows\Actions;

use Agent1o1\Workflows\Contracts\RunBudget;
use Agent1o1\Workflows\Exceptions\WorkflowValidationException;
use Agent1o1\Workflows\Jobs\DispatchNextNodesJob;
use Agent1o1\Workflows\Models\NodeRun;
use Agent1o1\Workflows\Models\Run;
use Agent1o1\Workflows\Models\Workflow;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

/**
 * Creates a `runs` row pinned to the workflow's `current_version_id`, never
 * the live draft, so editing a workflow never changes what an in-flight run
 * executes (docs/WORKFLOWS_PLAN.md), and dispatches the entry node(s).
 * Called from the Internal/Public API `RunController`s, `SubWorkflowCoordinator`/
 * `LoopCoordinator` (child runs, `$parentNode` set) and the trigger pipeline
 * (`App\Services\Triggers\TargetRunStarter`, docs/TRIGGERS_PLAN.md).
 *
 * Top-level runs go through `RunBudget` first, so a workspace out of credits
 * is refused before any node executes rather than after the LLM spend has
 * already happened. Child runs (`$parentNode` set) are exempt: see below.
 */
class StartWorkflowRunAction
{
    public function __construct(private readonly RunBudget $budget) {}

    /**
     * `$entryNodeKey` names the trigger node a trigger-fired run starts
     * from: the graph's other trigger nodes are skipped (see
     * `GraphAdvancer::startEntries()`). Null starts every entry node.
     *
     * `$breakpoints` names steps a manual top-level run stops before, for
     * debugging from the editor: see `Engine\Breakpoints`.
     *
     * @param  array<string, mixed>  $input
     * @param  array<int, string>  $breakpoints
     */
    public function execute(
        Workflow $workflow,
        array $input = [],
        ?Authenticatable $triggeredBy = null,
        string $triggerType = 'manual',
        ?NodeRun $parentNode = null,
        ?int $loopIndex = null,
        ?string $entryNodeKey = null,
        array $breakpoints = [],
    ): Run {
        $breakpoints = $parentNode === null && $triggerType === 'manual'
            ? array_values(array_unique($breakpoints))
            : [];

        if (! $workflow->isPublished()) {
            throw new WorkflowValidationException(['The workflow must be published before it can run.']);
        }

        // Only top-level runs are gated. A sub-workflow/loop child run is part
        // of work the parent already passed the gate for, and refusing it
        // mid-flight would strand the parent run rather than save any spend.
        //
        // The gate's checks (concurrent runs, dollar caps) only see runs that
        // already exist, so the check and the insert run under one
        // per-workspace lock: parallel starts can't all pass the gate before
        // any of them has created its run.
        $createRun = function () use ($workflow, $input, $triggeredBy, $triggerType, $parentNode, $loopIndex, $entryNodeKey, $breakpoints): Run {
            if ($parentNode === null) {
                $this->budget->ensureCanStart($workflow->workspace_id);
            }

            // `status`/`started_at` aren't in Run's #[Fillable] list (engine-
            // managed, not user-mass-assignable): create() would silently drop
            // them, so create first, then forceFill the status transition.
            $run = $workflow->runs()->create([
                'workspace_id' => $workflow->workspace_id,
                'runnable_type' => $workflow->getMorphClass(),
                'runnable_id' => $workflow->id,
                'workflow_id' => $workflow->id,
                'workflow_version_id' => $workflow->current_version_id,
                'trigger_type' => $triggerType,
                'entry_node_key' => $entryNodeKey,
                'breakpoints' => $breakpoints === [] ? null : $breakpoints,
                'input' => $input,
                'triggered_by' => $triggeredBy?->getAuthIdentifier(),
                'parent_run_id' => $parentNode?->run_id,
                'parent_node_id' => $parentNode?->id,
                'loop_index' => $loopIndex,
            ]);

            $run->markRunning();

            return $run;
        };

        $run = $parentNode === null
            ? $this->underStartLock($workflow->workspace_id, $createRun)
            : $createRun();

        DispatchNextNodesJob::dispatch($run->id);

        // With the sync queue driver the whole run may already have
        // completed synchronously by the time dispatch() returns: reload
        // so callers (controllers building a response right away) see the
        // current state instead of the "running" snapshot from above.
        return $run->fresh();
    }

    /**
     * @param  Closure(): Run  $callback
     */
    private function underStartLock(int|string $workspaceId, Closure $callback): Run
    {
        return Cache::lock("workflow-run-start:{$workspaceId}", 10)->block(5, $callback);
    }
}
