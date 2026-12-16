<?php

namespace App\Services\Workflows\Engine;

use App\Enums\NodeRunStatus;
use App\Enums\RunStatus;
use App\Enums\Workflows\FlowControlNodeType;
use App\Events\Runs\RunFailed;
use App\Events\Runs\RunStateChanged;
use App\Exceptions\InvalidNodeInputException;
use App\Exceptions\RunBudgetExceededException;
use App\Jobs\Workflows\DispatchNextNodesJob;
use App\Jobs\Workflows\ExecuteNodeJob;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Workflows\WorkflowEdge;
use App\Services\Ai\Access\MemberErrorMessage;
use App\Services\Secrets\PlatformSecrets;
use App\Services\Workflows\StepOptions;
use Throwable;

/**
 * Retry-vs-route-vs-fail policy for a failed `NodeRun`: ported design from
 * docs/WORKFLOWS_PLAN.md's `StepFailureHandler` section: exponential backoff
 * with jitter, redact credentials from the persisted error, and only route
 * down an `error` edge or fail the whole run once retries are exhausted.
 */
class StepFailureHandler
{
    public function __construct(
        private readonly PlatformSecrets $platformSecrets,
        private readonly RunCanceller $canceller,
    ) {}

    /**
     * @param  array{key: string, type: string, config: array<string, mixed>}  $nodeDefinition
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     * @param  array<int, string>  $secretValues  plaintext of the secrets this step used, from `ResolvedSecrets::sensitiveValues()`
     */
    public function handle(Run $run, NodeRun $nodeRun, array $nodeDefinition, array $graph, Throwable $e, array $secretValues = []): void
    {
        $options = StepOptions::fromNodeConfig($nodeDefinition['config'] ?? []);
        // An AI SDK error names the supplier: members get a plain reason.
        $message = $this->redact(MemberErrorMessage::for($e), $secretValues);

        // Only a node still `running` can fail or be retried: one cancelled
        // meanwhile stays cancelled, and neither retries nor a failed run
        // may resurrect it.
        if ($nodeRun->attempt < $options->maxAttempts && ! $e instanceof InvalidNodeInputException && ! $e instanceof RunBudgetExceededException) {
            $this->retry($nodeRun, $options, $message);

            return;
        }

        if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'status' => NodeRunStatus::Failed,
            'error' => $message,
            'finished_at' => now(),
        ])) {
            return;
        }

        $this->routeFailureOrFailRun($run, $nodeRun, $graph);
    }

    /**
     * Given an already-`Failed` `NodeRun`, either route down its `error`
     * edge (or, with `continue_on_error`, its unconditional edges), or fail
     * the whole run. Shared by the retries-exhausted path above and by
     * approval-rejection (`WorkflowRunner::resolveApproval()`) / wait-timeout
     * (`WorkflowRunner::expireWait()`), which fail a `NodeRun` without going
     * through a retry loop first.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public function routeFailureOrFailRun(Run $run, NodeRun $nodeRun, array $graph): void
    {
        if (self::handlesError($graph, $nodeRun->key) || self::carriesOn($graph, $nodeRun->key)) {
            DispatchNextNodesJob::afterSettling($run->id, $nodeRun->id);

            return;
        }

        $this->failRun($run, $nodeRun->error ?? 'Node failed.');
    }

    /**
     * A node whose child run failed, through the same policy as one that
     * threw: retried while it has attempts left, then routed or fatal.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public function handleFailedChild(Run $run, NodeRun $nodeRun, array $graph, string $message): void
    {
        $node = collect($graph['nodes'])->firstWhere('key', $nodeRun->key);
        $options = StepOptions::fromNodeConfig($node['config'] ?? []);

        if ($nodeRun->attempt < $options->maxAttempts) {
            $this->retry($nodeRun, $options, $message);

            return;
        }

        if ($nodeRun->transitionFrom([NodeRunStatus::Running], ['status' => NodeRunStatus::Failed, 'error' => $message, 'finished_at' => now()])) {
            $this->routeFailureOrFailRun($run, $nodeRun, $graph);
        }
    }

    /**
     * Whether the node has an `error` edge to follow when it fails.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public static function handlesError(array $graph, string $key): bool
    {
        return collect($graph['edges'])->contains(
            fn (array $edge) => $edge['from'] === $key && $edge['condition'] === WorkflowEdge::ERROR_CONDITION,
        );
    }

    /**
     * Whether the run goes on past the node's failure (`continue_on_error`).
     * Never past a rejected approval: someone said no.
     *
     * @param  array{nodes: array<int, array{key: string, type: string, config: array<string, mixed>}>, edges: array<int, array{from: string, to: string, condition: string|null}>}  $graph
     */
    public static function carriesOn(array $graph, string $key): bool
    {
        $node = collect($graph['nodes'])->firstWhere('key', $key);

        return $node !== null
            && $node['type'] !== FlowControlNodeType::HumanApproval->value
            && ! self::handlesError($graph, $key)
            && StepOptions::fromNodeConfig($node['config'])->continueOnError;
    }

    /**
     * The longest a retried node may still be waiting for its next attempt.
     */
    public static function longestBackoffSeconds(NodeRun $nodeRun): int
    {
        return $nodeRun->attempt < 2 ? 0 : (int) ceil(min(max($nodeRun->retry_delay_seconds, 1) * (2 ** ($nodeRun->attempt - 2)), 3600) * 1.25);
    }

    private function retry(NodeRun $nodeRun, StepOptions $options, string $message): void
    {
        $delay = $this->backoffSeconds($nodeRun->attempt, $options->retryDelaySeconds);

        if (! $nodeRun->transitionFrom([NodeRunStatus::Running], [
            'status' => NodeRunStatus::Pending,
            'attempt' => $nodeRun->attempt + 1,
            'error' => $message,
        ])) {
            return;
        }

        ExecuteNodeJob::dispatch($nodeRun->id)->delay(now()->addSeconds($delay));
    }

    /**
     * `min(base * 2^(attempt-1), 3600)` with ±25% jitter.
     */
    private function backoffSeconds(int $attempt, int $base): int
    {
        $base = max($base, 1);
        $exponential = min($base * (2 ** ($attempt - 1)), 3600);
        $jitter = $exponential * random_int(-25, 25) / 100;

        return max(0, (int) round($exponential + $jitter));
    }

    /**
     * A run that fails abandons its in-flight work exactly as a cancelled
     * one does, and for the same reasons, hence the shared `RunCanceller`.
     * Settling only `pending`/`running` nodes here used to leave the two
     * parked states behind: an approval on a failed run stayed actionable,
     * and a `Wait` node's public callback URL kept resolving. Child runs
     * a `subflow`/`loop` node started were left running too, billing for
     * output whose parent node has already settled.
     *
     * Public for `LostJobRecovery`, which fails a run whose traversal was
     * lost with no failed step to route from.
     */
    public function failRun(Run $run, string $message): void
    {
        // Before the run's own status flips, so a `NodeRunObserver` broadcast
        // and the `RunFailed` listeners see a consistent picture. The node
        // that caused the failure is already terminal, so it keeps its own
        // `failed` status and error message.
        $run->refresh();

        // A run cancelled (or already failed) while this node was failing
        // keeps that outcome.
        if ($run->status->isTerminal()) {
            return;
        }

        $this->canceller->settleInFlightNodeRuns($run);

        $terminal = collect(RunStatus::cases())->filter(fn (RunStatus $status): bool => $status->isTerminal())->map->value->all();

        $failed = Run::query()
            ->whereKey($run->id)
            ->whereNotIn('status', $terminal)
            ->update(['status' => RunStatus::Failed->value, 'error' => $message, 'finished_at' => now()]);

        if ($failed === 0) {
            return;
        }

        $run->refresh();

        // The atomic claim above is a query-level update, which bypasses
        // `RunObserver`: broadcast the transition here, or a watching Runs
        // list keeps showing the run as running.
        RunStateChanged::dispatch($run);

        // After the parent is terminal: a child settling mid-cancellation
        // resumes its parent node (`WorkflowRunner::resolveSubWorkflow()`),
        // which must find a run that has already stopped rather than one
        // still advertising itself as in flight.
        $this->canceller->cancelChildRuns($run);

        event(new RunFailed($run));
    }

    /**
     * The plaintext of the secrets this step actually resolved (the only
     * thing that catches a secret that isn't key-shaped), the platform's own
     * credentials, and anything key-shaped: see `PlatformSecrets`.
     *
     * @param  array<int, string>  $secretValues
     */
    private function redact(string $message, array $secretValues = []): string
    {
        return $this->platformSecrets->redact($message, $secretValues);
    }
}
