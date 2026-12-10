<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentEvalCase as BaseAgentEvalCase;
use Database\Factories\Agents\AgentEvalCaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AgentEvalCase extends BaseAgentEvalCase
{
    /** @use HasFactory<AgentEvalCaseFactory> */
    use HasFactory;

    /**
     * The app's own AgentEvalCase for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentEvalCase $agentEvalCase): self
    {
        return $agentEvalCase instanceof self ? $agentEvalCase : self::query()->findOrFail($agentEvalCase->getKey());
    }
}
