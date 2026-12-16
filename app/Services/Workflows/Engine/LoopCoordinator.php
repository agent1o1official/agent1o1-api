<?php

namespace App\Services\Workflows\Engine;

use App\Actions\Workflows\StartWorkflowRunAction;
use App\Enums\NodeRunStatus;
use App\Enums\RunStatus;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Workflows\Workflow;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Loop Mode as real child `runs` rows, one per item, not an in-handler batch:
 * see docs/WORKFLOWS_PLAN.md's `LoopCoordinator` entry. Each item runs
 * `config.workflow_id` as a child run (`input: {item, index}`); up to
 * `max_concurrent` run at once, releasing the next queued item as an earlier
 * one settles (`resume()`). `on_item_error` governs a mid-batch failure:
 * `fail_fast` fails the loop as soon as one item fails, releasing no further
 * items and cancelling those already in flight; `continue` tolerates item
 * failures and always succeeds once every item has settled; `collect_errors`
 * runs every item to completion (doesn't stop early) but fails the loop
 * overall if any item errored.
 *
 * Progress lives in `NodeRun.state` (docs/WORKFLOWS_AGENTS_BUILD_PLAN.md
 * Stage 4's `add_state_to_node_runs_table` migration) while the loop node's
 * own status stays `Running`: there's no dedicated table for this
 * bookkeeping, and it's never queried outside this class.
 */
class LoopCoordinator
{
    public function __construct(
        private readonly StartWorkflowRunAction $startWorkflowRun,
        private readonly StepFailureHandler $failureHandler,
        private readonly RunCanceller $canceller,
        private readonly RunNesting $nesting,
    ) {}

    /**
     * @param  array{key: string, type: string, config: array<string, mixed>}  $nodeDefinition
     * @param  array<string, mixed>  $context
     */
    public function start(Run $run, NodeRun $nodeRun, array $nodeDefinition, array $context): void
    {
        $config = $nodeDefinition['config'] ?? [];
        $items = array_values((array) Arr::get($context, $config['items_path'] ?? '', []));
        // Scoped to the run's own workspace: `workflow_id` is plain config, and
        // an unscoped lookup would let one workspace run another's published
        // workflow, and read its output back through this node.
        $childWorkflow = Workflow::query()
            ->whereKey($config['workflow_id'] ?? null)
            ->where('workspace_id', $run->workspace_id)
            ->first();

        if ($childWorkflow === null || ! $childWorkflow->isPublished()) {
            $this->fail($run, $nodeRun, 'The referenced sub-workflow does not exist or is not published.');

            return;
        }

        if (($problem = $this->nesting->problem($run, $childWorkflow)) !== null) {
            $this->fail($run, $nodeRun, $problem);

            return;
        }

        // Every settle below is conditional on the node still being
        // `running` (claimed by `WorkflowRunner::executeStep()`): a run
        // cancelled since then keeps its node cancelled and starts nothing.
        if ($items === []) {
            if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
                'status' => NodeRunStatus::Completed,
                'output' => ['results' => [], 'errors' => []],
                'finished_at' => now(),
            ])) {
                return;
            }

            DispatchNextNodesJob::afterSettling($run->id, $nodeRun->id);

            return;
        }

        $started = $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'state' => [
                'items' => $items,
                'workflow_id' => $childWorkflow->id,
                'max_concurrent' => max(1, (int) ($config['max_concurrent'] ?? 1)),
                'on_item_error' => $config['on_item_error'] ?? 'fail_fast',
                'next_index' => 0,
                'results' => [],
                'errors' => [],
                'failed' => false,
            ],
        ]);

        if (! $started) {
            return;
        }

        $this->releaseNext($nodeRun->fresh());
    }

    /**
     * Records one settled child and releases the next item. Children settle
     * on several workers at once, so every read-modify-write of the loop's
     * `state` happens under the loop node's row lock: without it two
     * children settling together read the same state, and one's result was
     * lost or the same next item was started twice.
     */
    public function resume(Run $childRun, NodeRun $nodeRun): void
    {
        $recorded = DB::transaction(function () use ($childRun, $nodeRun): ?NodeRun {
            $locked = $this->lock($nodeRun);

            // Already finished (e.g. fail_fast already tripped by a sibling,
            // or a replayed settle event): later-arriving siblings are no-ops.
            if ($locked === null) {
                return null;
            }

            $state = $locked->state;
            $index = (string) $childRun->loop_index;

            if ($childRun->status === RunStatus::Completed) {
                $state['results'][$index] = $childRun->output;
            } else {
                $state['errors'][$index] = $childRun->error;

                if (($state['on_item_error'] ?? 'fail_fast') === 'fail_fast') {
                    $state['failed'] = true;
                }
            }

            $locked->forceFill(['state' => $state])->save();

            return $locked;
        });

        if ($recorded === null) {
            return;
        }

        if ($recorded->state['failed'] ?? false) {
            // `fail_fast` means stop, not "stop starting new ones": items
            // already in flight are cancelled too. Leaving them would keep
            // siblings running (and billing) to produce results for a loop
            // node that has already settled and will never read them.
            //
            // Safe to do mid-`resume()`: nothing resumes a parent on a
            // *cancelled* child (only the completed/failed listeners do), so
            // this can't re-enter and record a cancelled item as an error.
            $this->canceller->cancelChildRunsOfNode($recorded);

            $this->finish($recorded, onlyOnceSettled: false);

            return;
        }

        $this->releaseNext($recorded);

        $this->finish($recorded, onlyOnceSettled: true);
    }

    /**
     * Starts as many queued items as available concurrency slots allow. Each
     * item is claimed under the row lock (`claimNextItem()`) and its child run
     * started only after the lock is released: starting a child queues its
     * first job, which must not run before the child's row is committed.
     * Under the sync queue driver starting a child can cascade all the way
     * back into a nested `resume()`/`releaseNext()`, which is why the state
     * is re-read for every claim.
     */
    private function releaseNext(NodeRun $nodeRun): void
    {
        while (($claim = $this->claimNextItem($nodeRun)) !== null) {
            $this->startWorkflowRun->execute(
                Workflow::find($claim['workflow_id']),
                ['item' => $claim['item'], 'index' => $claim['index']],
                triggerType: 'loop',
                parentNode: $nodeRun,
                loopIndex: $claim['index'],
            );

            // A cancellation that landed between the claim and the child's
            // creation looked for children before this one existed: stop it
            // here, so it doesn't run (and bill) for a settled loop.
            if (! NodeRun::query()->whereKey($nodeRun->id)->where('status', NodeRunStatus::Running)->exists()) {
                $this->canceller->cancelChildRunsOfNode($nodeRun);

                return;
            }
        }
    }

    /**
     * Takes the next item if a concurrency slot is free. Items in flight are
     * counted from the locked state (claimed minus settled) rather than by
     * querying child runs, whose rows don't exist yet for an item claimed a
     * moment ago by another worker.
     *
     * @return array{index: int, item: mixed, workflow_id: string}|null
     */
    private function claimNextItem(NodeRun $nodeRun): ?array
    {
        return DB::transaction(function () use ($nodeRun): ?array {
            $locked = $this->lock($nodeRun);

            if ($locked === null) {
                return null;
            }

            $state = $locked->state;

            if ($state['failed'] ?? false) {
                return null;
            }

            $inFlight = $state['next_index'] - count($state['results']) - count($state['errors']);

            if ($inFlight >= $state['max_concurrent'] || $state['next_index'] >= count($state['items'])) {
                return null;
            }

            $index = $state['next_index'];
            $state['next_index']++;

            $locked->forceFill(['state' => $state])->save();

            return ['index' => $index, 'item' => $state['items'][$index], 'workflow_id' => $state['workflow_id']];
        });
    }

    /**
     * Settles the loop node, exactly once: the status change happens under
     * the row lock, so two children settling last at the same moment can't
     * both complete it (or both fail it). `$onlyOnceSettled` leaves it
     * running while items are still out; `fail_fast` passes false to stop now.
     */
    private function finish(NodeRun $nodeRun, bool $onlyOnceSettled): void
    {
        $settled = DB::transaction(function () use ($nodeRun, $onlyOnceSettled): ?NodeRun {
            $locked = $this->lock($nodeRun);

            if ($locked === null) {
                return null;
            }

            $state = $locked->state;

            if ($onlyOnceSettled && count($state['results']) + count($state['errors']) < count($state['items'])) {
                return null;
            }

            $output = ['results' => $this->inItemOrder($state['results']), 'errors' => $this->inItemOrder($state['errors'])];

            if ($output['errors'] !== [] && ($state['on_item_error'] ?? 'fail_fast') !== 'continue') {
                $locked->forceFill([
                    'status' => NodeRunStatus::Failed,
                    'error' => 'One or more loop items failed.',
                    'output' => $output,
                    'finished_at' => now(),
                ])->save();

                return $locked;
            }

            $locked->forceFill([
                'status' => NodeRunStatus::Completed,
                'output' => $output,
                'finished_at' => now(),
                'pending_advance' => true,
            ])->save();

            return $locked;
        });

        if ($settled === null) {
            return;
        }

        $run = $settled->run;

        if ($settled->status === NodeRunStatus::Completed) {
            DispatchNextNodesJob::afterSettling($run->id, $settled->id);

            return;
        }

        $this->failureHandler->routeFailureOrFailRun($run, $settled, $run->workflowVersion->graph);
    }

    /**
     * The loop node's row, locked for the surrounding transaction, or null
     * once it has stopped running.
     */
    private function lock(NodeRun $nodeRun): ?NodeRun
    {
        $locked = NodeRun::query()->whereKey($nodeRun->id)->lockForUpdate()->first();

        return $locked?->status === NodeRunStatus::Running ? $locked : null;
    }

    /**
     * Results and errors are keyed by item index, but children settle in any
     * order, so they were stored in that order: a loop running items in
     * parallel gave its results back shuffled, and as a JSON object rather
     * than a list. Put back in item order, they are a list again whenever
     * every item has one.
     *
     * @param  array<int|string, mixed>  $byIndex
     * @return array<int, mixed>
     */
    private function inItemOrder(array $byIndex): array
    {
        ksort($byIndex);

        return $byIndex;
    }

    private function fail(Run $run, NodeRun $nodeRun, string $message): void
    {
        if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'status' => NodeRunStatus::Failed,
            'error' => $message,
            'output' => null,
            'started_at' => $nodeRun->started_at ?? now(),
            'finished_at' => now(),
        ])) {
            return;
        }

        $this->failureHandler->routeFailureOrFailRun($run, $nodeRun, $run->workflowVersion->graph);
    }
}
