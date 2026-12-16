<?php

namespace App\Jobs\Workflows;

use App\Ai\Observability\AiCallContext;
use App\Enums\NodeCategory;
use App\Enums\Queue;
use App\Models\Runs\NodeRun;
use App\Services\Billing\CreditReservations;
use App\Services\Workflows\Engine\LostJobRecovery;
use App\Services\Workflows\NodeRegistry;
use App\Services\Workflows\WorkflowRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Executes exactly one `NodeRun` via `WorkflowRunner::executeStep()`. Kept
 * separate from `DispatchNextNodesJob` (its own `Queue::WorkflowExecute`
 * queue/supervisor) so a burst of cheap node executions can't starve
 * (or be starved by) the traversal work that decides what runs next. See
 * docs/STRUCTURE.md's "Queues & Horizon" table.
 */
class ExecuteNodeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Set on the copy `LostJobRecovery` queues after this job was lost once:
     * see `DispatchNextNodesJob::$afterLoss`.
     */
    public bool $afterLoss = false;

    /**
     * `$pastBreakpoint` is set when someone continues a step that stopped at
     * a breakpoint, so it runs instead of stopping again. A lost job that is
     * queued again without it stops once more, which only asks for another
     * Continue.
     */
    public function __construct(public string $nodeRunId, public bool $pastBreakpoint = false)
    {
        $this->onQueue(Queue::WorkflowExecute->value);
    }

    public function handle(WorkflowRunner $runner): void
    {
        $nodeRun = NodeRun::find($this->nodeRunId);

        if ($nodeRun === null) {
            return;
        }

        $workspaceId = $nodeRun->run?->workspace_id;
        $execute = fn () => app(AiCallContext::class)->run([
            'workspace_id' => $workspaceId,
            'user_id' => $nodeRun->run?->triggered_by,
            'feature' => 'workflow_node',
            'run_id' => $nodeRun->run_id,
            'subject_type' => 'node_run',
            'subject_id' => $nodeRun->id,
        ], fn () => $runner->executeStep($nodeRun, $this->pastBreakpoint));

        // An AI step holds a typical charge while it runs, so other work
        // starting meanwhile sees the credits it is about to spend.
        if ($workspaceId !== null && $this->isAiStep($nodeRun->type)) {
            $reservations = app(CreditReservations::class);
            $reservations->holding($workspaceId, 'node_run', $nodeRun->id, $reservations->aiStepCredits(), $execute);

            return;
        }

        $execute();
    }

    /**
     * The job stopped without finishing (its worker was killed or it ran
     * past its timeout) and the queue has given up on it: see
     * `LostJobRecovery`. Errors inside the step itself never reach here,
     * since `WorkflowRunner::executeStep()` handles them.
     */
    public function failed(?Throwable $exception): void
    {
        app(LostJobRecovery::class)->afterLostStep($this->nodeRunId, $this->afterLoss, $this->pastBreakpoint);
    }

    private function isAiStep(string $type): bool
    {
        return app(NodeRegistry::class)->descriptor($type)?->category === NodeCategory::AiAutomation->value;
    }
}
