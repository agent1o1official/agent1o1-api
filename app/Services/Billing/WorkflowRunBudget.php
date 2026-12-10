<?php

namespace App\Services\Billing;

use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Workflows\Contracts\RunBudget;
use Agent1o1\Workflows\Models\NodeRun as BaseNodeRun;
use Agent1o1\Workflows\Models\Run as BaseRun;
use App\Models\Runs\Run;
use App\Models\Workspaces\Workspace;
use App\Services\Workflows\NodeCatalog;
use Closure;

/**
 * A workflow run's credits: `CreditGate` before it starts, `CostGuard`'s
 * per-run budget before each step, and an AI step holds a typical charge
 * while it runs (`CreditReservations`), so other work starting meanwhile
 * sees the credits it is about to spend.
 */
class WorkflowRunBudget implements RunBudget
{
    public function __construct(
        private readonly CreditGate $creditGate,
        private readonly CostGuard $costGuard,
        private readonly CreditReservations $reservations,
        private readonly NodeCatalog $nodeCatalog,
    ) {}

    public function ensureCanStart(string $workspaceId): void
    {
        $this->creditGate->assertCanStartWorkflowRun(Workspace::query()->findOrFail($workspaceId));
    }

    public function ensureWithinBudget(BaseRun $run): void
    {
        // The engine hands over the app's own run (see `Workflows::useModel()`).
        $this->costGuard->assertRunWithinBudget($run instanceof Run ? $run : Run::query()->findOrFail($run->getKey()));
    }

    public function whileStepRuns(BaseNodeRun $nodeRun, Closure $step): void
    {
        $workspaceId = $nodeRun->run?->workspace_id;

        if ($workspaceId === null || ! $this->isAiStep($nodeRun->type)) {
            $step();

            return;
        }

        $this->reservations->holding($workspaceId, 'node_run', $nodeRun->id, $this->reservations->aiStepCredits(), $step);
    }

    private function isAiStep(string $type): bool
    {
        return $this->nodeCatalog->descriptor($type)?->category === NodeCategory::AiAutomation->value;
    }
}
