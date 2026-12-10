<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentMessage as BaseAgentMessage;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Artifacts\Artifact;
use App\Models\Billing\CreditTransaction;
use Database\Factories\Agents\AgentMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AgentMessage extends BaseAgentMessage
{
    /** @use HasFactory<AgentMessageFactory> */
    use HasFactory;

    /**
     * The app's own AgentMessage for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentMessage $agentMessage): self
    {
        return $agentMessage instanceof self ? $agentMessage : self::query()->findOrFail($agentMessage->getKey());
    }

    /**
     * Files a member sent along with this (user) message. Stored as
     * `Artifact`s and handed to the model with the message on every turn:
     * see `AgentRunner::openTurn()` and `WorkspaceAgent::messages()`.
     *
     * @return HasMany<Artifact, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Artifact::class);
    }

    /**
     * The `CreditTransaction` this turn was billed under: see
     * `NodeRun::creditTransaction()`'s docblock for why this isn't a real
     * `morphOne`.
     *
     * @return HasOne<CreditTransaction, $this>
     */
    public function creditTransaction(): HasOne
    {
        return $this->hasOne(CreditTransaction::class, 'source_id')
            ->where('source_type', CreditTransactionType::AgentStep);
    }
}
