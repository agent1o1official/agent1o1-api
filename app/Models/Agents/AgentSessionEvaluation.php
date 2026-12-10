<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentSessionEvaluation as BaseAgentSessionEvaluation;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Billing\CreditTransaction;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentSessionEvaluationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AgentSessionEvaluation extends BaseAgentSessionEvaluation
{
    /** @use HasFactory<AgentSessionEvaluationFactory> */
    use HasFactory;

    /**
     * The app's own AgentSessionEvaluation for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentSessionEvaluation $agentSessionEvaluation): self
    {
        return $agentSessionEvaluation instanceof self ? $agentSessionEvaluation : self::query()->findOrFail($agentSessionEvaluation->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * The `CreditTransaction` this grading was billed under: see
     * `NodeRun::creditTransaction()`'s docblock for why this isn't a real
     * `morphOne`.
     *
     * @return HasOne<CreditTransaction, $this>
     */
    public function creditTransaction(): HasOne
    {
        return $this->hasOne(CreditTransaction::class, 'source_id')
            ->where('source_type', CreditTransactionType::SessionEvaluation);
    }
}
