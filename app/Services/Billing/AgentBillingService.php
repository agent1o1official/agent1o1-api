<?php

namespace App\Services\Billing;

use Agent1o1\Agents\Contracts\AgentBilling;
use Agent1o1\Toolbox\Runs\Run;
use App\Actions\Billing\DeductCreditsAction;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Workspaces\Workspace;
use Closure;
use Illuminate\Support\Str;

/**
 * Agent work's credits: `CreditGate` before it starts, `CreditMeter` and
 * `DeductCreditsAction` for what a turn does on the side, and a typical
 * turn's charge held while it runs (`CreditReservations`).
 */
class AgentBillingService implements AgentBilling
{
    public function __construct(
        private readonly CreditGate $creditGate,
        private readonly CreditMeter $meter,
        private readonly DeductCreditsAction $deductCredits,
        private readonly CreditReservations $reservations,
    ) {}

    public function ensureCanStart(string $workspaceId): void
    {
        $this->creditGate->assertCanStartRun(Workspace::query()->findOrFail($workspaceId));
    }

    public function chargeForEmbeddings(string $workspaceId, string $sourceId, array $usage, string $reason): void
    {
        $this->charge($workspaceId, $this->meter->costForEmbeddings($usage), CreditTransactionType::KnowledgeIngestion, $sourceId, $reason);
    }

    public function chargeForActionReview(string $workspaceId, array $usage): void
    {
        $this->charge($workspaceId, $this->meter->costForActionReview($usage), CreditTransactionType::ActionReview, (string) Str::uuid(), 'Agent action review');
    }

    public function chargeForToolNode(string $workspaceId, string $nodeType, ?array $usage): void
    {
        $this->charge($workspaceId, $this->meter->costForAgentToolNode($nodeType, $usage), CreditTransactionType::AgentToolNode, (string) Str::uuid(), "Agent tool '{$nodeType}'");
    }

    public function whileTurnRuns(Run $run, Closure $turn): void
    {
        $this->reservations->holding($run->workspace_id, 'run', $run->id, $this->reservations->agentTurnCredits(), $turn);
    }

    /**
     * Side work is charged even past the workspace's balance: it already ran.
     */
    private function charge(string $workspaceId, int $credits, CreditTransactionType $type, string $sourceId, string $reason): void
    {
        if ($credits === 0) {
            return;
        }

        $this->deductCredits->execute(Workspace::query()->findOrFail($workspaceId), $type, $sourceId, $credits, $reason, allowOverdraft: true);
    }
}
