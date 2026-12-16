<?php

namespace App\Jobs\Workflows;

use App\Enums\Queue;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Services\Workflows\Engine\GraphAdvancer;
use App\Services\Workflows\Engine\LostJobRecovery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Resolves what's ready to run next for a `Run` and dispatches one
 * `ExecuteNodeJob` per ready node, either from the start (`$settledNodeRunId`
 * null, entry nodes) or after a node settles. Kept on its own queue/
 * supervisor (`Queue::WorkflowDispatch`) separate from `ExecuteNodeJob`'s
 * `Queue::WorkflowExecute`, per docs/STRUCTURE.md's "Queues & Horizon" table.
 */
class DispatchNextNodesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Set on the copy `LostJobRecovery` queues after this job was lost once,
     * so a second loss fails the run instead of looping. A plain property
     * rather than a constructor argument: jobs already queued before it
     * existed unserialize with the default.
     */
    public bool $afterLoss = false;

    /**
     * `$continueOnError` is no longer read: the graph says it. It stays so a
     * worker of the previous release can still run jobs queued by this one
     * during a deploy.
     */
    public function __construct(
        public string $runId,
        public ?string $settledNodeRunId = null,
        public bool $continueOnError = false,
    ) {
        $this->onQueue(Queue::WorkflowDispatch->value);
    }

    /**
     * Queues the traversal that follows a settled node, flagging the node as
     * still owing its successors until `GraphAdvancer::advance()` has created
     * them, so a sibling branch can't complete the run in between.
     */
    public static function afterSettling(string $runId, string $settledNodeRunId): PendingDispatch
    {
        NodeRun::query()->whereKey($settledNodeRunId)->update(['pending_advance' => true]);

        return static::dispatch($runId, $settledNodeRunId);
    }

    public function handle(GraphAdvancer $advancer): void
    {
        $run = Run::find($this->runId);

        if ($run === null) {
            return;
        }

        $graph = $run->workflowVersion->graph;

        if ($this->settledNodeRunId === null) {
            $advancer->startEntries($run, $graph);

            return;
        }

        $settledNode = NodeRun::find($this->settledNodeRunId);

        if ($settledNode === null) {
            return;
        }

        $advancer->advance($run, $settledNode, $graph);
    }

    /**
     * The job stopped without finishing or threw, and the queue has given
     * up on it: see `LostJobRecovery`.
     */
    public function failed(?Throwable $exception): void
    {
        app(LostJobRecovery::class)->afterLostAdvance($this);
    }
}
