<?php

namespace App\Services\Workflows\Engine;

use App\Enums\NodeRunStatus;
use App\Enums\RunStatus;
use App\Enums\Workflows\FlowControlNodeType;
use App\Events\Runs\RunCompleted;
use App\Jobs\Workflows\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Workflows\WorkflowEdge;
use App\Services\Triggers\TriggerNodes;
use App\Services\Workflows\StepOptions;
use App\Services\Workflows\WorkflowIo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Drives traversal of the immutable `WorkflowVersion.graph` snapshot a `Run`
 * is pinned to (never the live, editable `WorkflowNode`/`WorkflowEdge`
 * rows: see docs/WORKFLOWS_PLAN.md's `workflow_versions` note on why).
 * Ported design from docs/WORKFLOWS_PLAN.md's `Services/Workflows/Engine/
 * GraphAdvancer` section; ERROR_CONDITION lives on `WorkflowEdge` since the
 * graph snapshot's edges use the same string.
 *
 * @phpstan-type NodeShape array{key: string, type: string, config: array<string, mixed>}
 * @phpstan-type EdgeShape array{from: string, to: string, condition: string|null}
 * @phpstan-type GraphShape array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}
 */
class GraphAdvancer
{
    /**
     * Mirrors `NodeRunStatus::isTerminal()`: kept as a literal array here
     * since it's used inside a query builder clause, not against a hydrated
     * enum instance.
     *
     * @var array<int, NodeRunStatus>
     */
    private const array TERMINAL_NODE_RUN_STATUSES = [
        NodeRunStatus::Completed,
        NodeRunStatus::Failed,
        NodeRunStatus::Skipped,
        NodeRunStatus::Cancelled,
    ];

    /**
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public function startEntries(Run $run, array $graph): void
    {
        if ($run->status->isTerminal()) {
            return;
        }

        $created = DB::transaction(function () use ($run, $graph): array {
            $locked = Run::whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal()) {
                return [];
            }

            $entryKeys = self::entryKeys($graph);

            if ($run->entry_node_key !== null && in_array($run->entry_node_key, $entryKeys, true)) {
                $entryKeys = $this->startFromTrigger($run, $run->entry_node_key, $entryKeys, $graph);
            }

            return $this->createPending($run, $entryKeys, $graph);
        });

        $this->dispatchCreated($created);

        $this->finishIfDone($run);
    }

    /**
     * A trigger-fired run starts at its own trigger node plus every entry
     * node that isn't a trigger (an Input step, say), not at the graph's
     * other trigger nodes. Everything only those other triggers lead to is
     * recorded `skipped` up front, so a Join Paths fed by both branches sees
     * a settled source instead of waiting forever. A step both branches
     * lead to stays reachable and runs normally, which `skip()`'s recursive
     * propagation would get wrong, hence no reuse of it here.
     *
     * @param  array<int, string>  $entryKeys
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     * @return array<int, string>
     */
    private function startFromTrigger(Run $run, string $entryNodeKey, array $entryKeys, array $graph): array
    {
        $typesByKey = collect($graph['nodes'])->pluck('type', 'key');
        $nodesByKey = collect($graph['nodes'])->keyBy('key');
        $triggerNodes = app(TriggerNodes::class);

        $activeKeys = array_values(array_filter(
            $entryKeys,
            fn (string $key): bool => $key === $entryNodeKey || ! $triggerNodes->isTriggerEntry($nodesByKey->get($key)),
        ));

        $reachable = array_fill_keys($activeKeys, true);
        $queue = $activeKeys;

        while ($queue !== []) {
            $from = array_shift($queue);

            foreach ($graph['edges'] as $edge) {
                if ($edge['from'] === $from && ! isset($reachable[$edge['to']])) {
                    $reachable[$edge['to']] = true;
                    $queue[] = $edge['to'];
                }
            }
        }

        foreach ($typesByKey as $key => $type) {
            if (isset($reachable[$key])) {
                continue;
            }

            try {
                $nodeRun = DB::transaction(fn (): NodeRun => $run->nodeRuns()->create(['key' => $key, 'type' => $type, 'input' => $run->input]));
            } catch (UniqueConstraintViolationException) {
                continue;
            }

            $nodeRun->forceFill(['status' => NodeRunStatus::Skipped, 'finished_at' => now()])->save();
        }

        return $activeKeys;
    }

    /**
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public function advance(Run $run, NodeRun $settledNode, array $graph): void
    {
        // A run cancelled while this traversal was queued must not sprout
        // new work: `WorkflowRunner::cancel()` already settled everything
        // it could see, and `executeStep()` catches whatever slips past.
        if ($run->status->isTerminal()) {
            return;
        }

        // Everything that creates this node's successors (and the flag
        // clearing that tells `finishIfDone()` it has) runs under the run's
        // row lock, the same lock `finishIfDone()` takes, so a sibling
        // branch can't judge the run finished while only some successors
        // exist.
        $created = DB::transaction(function () use ($run, $settledNode, $graph): array {
            $locked = Run::whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal()) {
                return [];
            }

            // Cleared first: from here on this node has reached its
            // successors, which `readiness()` goes by.
            NodeRun::query()->whereKey($settledNode->id)->update(['pending_advance' => false]);

            return $this->createPending($run, $this->readyAfter($run, $settledNode->key, $graph), $graph);
        });

        $this->dispatchCreated($created);

        $this->finishIfDone($run);
    }

    /**
     * The nodes a settled node makes ready to run. Those nothing can lead to
     * any more are recorded `skipped` here, and whatever they led to is
     * judged in turn.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     * @return array<int, string>
     */
    private function readyAfter(Run $run, string $settledKey, array $graph): array
    {
        $ready = [];
        $settled = [$settledKey];

        while ($settled !== []) {
            $from = array_shift($settled);
            $targets = collect($graph['edges'])->where('from', $from)->pluck('to')->unique();

            foreach ($targets as $key) {
                $readiness = $this->readiness($run, $key, $graph);

                if ($readiness === true) {
                    $ready[] = $key;
                } elseif ($readiness === false && $this->createSkipped($run, $key, $graph)) {
                    $settled[] = $key;
                }
            }
        }

        return array_values(array_unique($ready));
    }

    /**
     * Whether a node runs (`true`), never will (`false`), or can't be told
     * yet (`null`), from every edge into it.
     *
     * An ordinary node runs as soon as one edge into it is taken and is only
     * skipped once none can be: two branches of a router that meet again must
     * not have their shared next step skipped by the branch not taken. A
     * `join_paths` (Merge) node waits for every edge to be decided.
     *
     * A source that settled but hasn't moved the run on yet
     * (`pending_advance`), such as a Delay still passing, counts as open.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function readiness(Run $run, string $key, array $graph): ?bool
    {
        $incoming = collect($graph['edges'])->where('to', $key);
        $sources = $run->nodeRuns()->whereIn('key', $incoming->pluck('from')->unique())->get()->keyBy('key');
        $taken = false;
        $open = false;

        foreach ($incoming as $edge) {
            $source = $sources->get($edge['from']);

            if ($source === null || $source->pending_advance || ! in_array($source->status, self::TERMINAL_NODE_RUN_STATUSES, true)) {
                $open = true;
            } elseif ($this->edgeMatches($edge, $source, $graph)) {
                $taken = true;
            }
        }

        $type = collect($graph['nodes'])->firstWhere('key', $key)['type'] ?? null;

        if ($type === FlowControlNodeType::JoinPaths->value) {
            return $open ? null : $taken;
        }

        if ($taken) {
            return true;
        }

        return $open ? null : false;
    }

    /**
     * @param  array{from: string, to: string, condition: string|null}  $edge
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function edgeMatches(array $edge, NodeRun $settledNode, array $graph): bool
    {
        $isErrorEdge = $edge['condition'] === WorkflowEdge::ERROR_CONDITION;

        if ($settledNode->status === NodeRunStatus::Failed) {
            // `continue_on_error`, no error edge taken: treat the failure as
            // a soft success for unconditional edges only: there's no
            // usable `result` output to match a conditioned edge against.
            return $isErrorEdge || ($edge['condition'] === null && StepFailureHandler::carriesOn($graph, $settledNode->key));
        }

        if ($isErrorEdge || $settledNode->status !== NodeRunStatus::Completed) {
            return false;
        }

        return $edge['condition'] === null || ($settledNode->output['result'] ?? null) === $edge['condition'];
    }

    /**
     * Idempotent: a unique-constraint race on `(run_id, key)` means another
     * branch already created this `NodeRun`: the loser is a no-op, not a
     * duplicate. See docs/WORKFLOWS_PLAN.md's "Idempotent step creation".
     *
     * @param  array<int, string>  $keys
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function createPending(Run $run, array $keys, array $graph): array
    {
        $created = [];

        foreach ($keys as $key) {
            $node = collect($graph['nodes'])->firstWhere('key', $key);
            $type = $node['type'] ?? null;

            if ($type === null) {
                continue;
            }

            // The retry knobs are persisted on the row so what the API
            // reports is what the failure handler will actually do.
            $options = StepOptions::fromNodeConfig($node['config'] ?? []);

            try {
                // A savepoint, so losing the unique `(run_id, key)` race
                // doesn't abort the surrounding transaction.
                $created[] = DB::transaction(fn (): NodeRun => $run->nodeRuns()->create([
                    'key' => $key,
                    'type' => $type,
                    'input' => $run->input,
                    'max_attempts' => $options->maxAttempts,
                    'retry_delay_seconds' => $options->retryDelaySeconds,
                ]));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        return $created;
    }

    /**
     * @param  array<int, NodeRun>  $created
     */
    private function dispatchCreated(array $created): void
    {
        foreach ($created as $nodeRun) {
            ExecuteNodeJob::dispatch($nodeRun->id);
        }
    }

    /**
     * Records a node as `skipped`, unless a sibling branch already made it.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    private function createSkipped(Run $run, string $key, array $graph): bool
    {
        $type = collect($graph['nodes'])->firstWhere('key', $key)['type'] ?? null;

        if ($type === null) {
            return false;
        }

        try {
            // `status`/`finished_at` aren't in NodeRun's #[Fillable] list
            // (engine-managed), so create first, then forceFill.
            $nodeRun = DB::transaction(fn (): NodeRun => $run->nodeRuns()->create(['key' => $key, 'type' => $type, 'input' => $run->input]));
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        $nodeRun->forceFill(['status' => NodeRunStatus::Skipped, 'finished_at' => now()])->save();

        return true;
    }

    /**
     * Completes the run once nothing is left in flight, under
     * `lockForUpdate()` so two branches settling simultaneously can't both
     * observe "nothing pending" and race to complete a run whose sibling
     * node is about to be created. The run's output is its Output steps'
     * values when the graph has any, otherwise every completed step's output.
     */
    public function finishIfDone(Run $run): void
    {
        $completed = DB::transaction(function () use ($run): ?Run {
            $locked = Run::whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal()) {
                return null;
            }

            // Anything non-terminal counts as in flight, not just
            // Pending/Running but AwaitingApproval/AwaitingCallback too, or
            // a paused HumanApproval/Wait node would let the run complete
            // out from under it.
            // A node that settled but still owes its successors
            // (`pending_advance`) counts too: they don't exist yet.
            $stillInFlight = $locked->nodeRuns()
                ->where(fn ($query) => $query
                    ->whereNotIn('status', self::TERMINAL_NODE_RUN_STATUSES)
                    ->orWhere('pending_advance', true))
                ->exists();

            if ($stillInFlight) {
                return null;
            }

            $completedOutputs = $locked->nodeRuns()
                ->where('status', NodeRunStatus::Completed)
                ->pluck('output', 'key')
                ->all();

            $locked->forceFill([
                'status' => RunStatus::Completed,
                'output' => WorkflowIo::runResult($locked->workflowVersion->graph ?? [], $completedOutputs) ?? $completedOutputs,
                'finished_at' => now(),
            ])->save();

            return $locked;
        });

        if ($completed !== null) {
            event(new RunCompleted($completed));
        }
    }

    /**
     * Where a run starts: the nodes no healthy-path edge leads into, leaving
     * out those that only handle another node's failure. A handler used to
     * count as an entry, so it ran at the start of every run, failure or not.
     *
     * A node an `error` edge leads *back* to from further down still starts
     * the run: nothing else would.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     * @return array<int, string>
     */
    public static function entryKeys(array $graph): array
    {
        $hasIncoming = [];
        $handles = [];

        foreach ($graph['edges'] as $edge) {
            if ($edge['condition'] === WorkflowEdge::ERROR_CONDITION) {
                $handles[$edge['to']][] = $edge['from'];
            } else {
                $hasIncoming[$edge['to']] = true;
            }
        }

        return array_values(array_filter(
            array_map(fn (array $node) => $node['key'], $graph['nodes']),
            fn (string $key) => ! isset($hasIncoming[$key]) && array_diff($handles[$key] ?? [], self::reachableFrom($graph, $key)) === [],
        ));
    }

    /**
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     * @return array<int, string>
     */
    private static function reachableFrom(array $graph, string $key): array
    {
        $reachable = [$key => true];
        $queue = [$key];

        while ($queue !== []) {
            $from = array_shift($queue);

            foreach ($graph['edges'] as $edge) {
                if ($edge['from'] === $from && ! isset($reachable[$edge['to']])) {
                    $reachable[$edge['to']] = true;
                    $queue[] = $edge['to'];
                }
            }
        }

        return array_map(strval(...), array_keys($reachable));
    }
}
