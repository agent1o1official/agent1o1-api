<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentEvalCaseResult as BaseAgentEvalCaseResult;
use Database\Factories\Agents\AgentEvalCaseResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AgentEvalCaseResult extends BaseAgentEvalCaseResult
{
    /** @use HasFactory<AgentEvalCaseResultFactory> */
    use HasFactory;

    /**
     * The app's own AgentEvalCaseResult for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentEvalCaseResult $agentEvalCaseResult): self
    {
        return $agentEvalCaseResult instanceof self ? $agentEvalCaseResult : self::query()->findOrFail($agentEvalCaseResult->getKey());
    }
}
