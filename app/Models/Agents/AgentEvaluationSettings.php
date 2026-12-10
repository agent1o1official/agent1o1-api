<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentEvaluationSettings as BaseAgentEvaluationSettings;
use Database\Factories\Agents\AgentEvaluationSettingsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AgentEvaluationSettings extends BaseAgentEvaluationSettings
{
    /** @use HasFactory<AgentEvaluationSettingsFactory> */
    use HasFactory;

    /**
     * The app's own AgentEvaluationSettings for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentEvaluationSettings $agentEvaluationSettings): self
    {
        return $agentEvaluationSettings instanceof self ? $agentEvaluationSettings : self::query()->findOrFail($agentEvaluationSettings->getKey());
    }
}
