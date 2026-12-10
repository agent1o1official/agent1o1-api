<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentPlan as BaseAgentPlan;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentPlan extends BaseAgentPlan
{
    /** @use HasFactory<AgentPlanFactory> */
    use HasFactory;

    /**
     * The app's own AgentPlan for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentPlan $agentPlan): self
    {
        return $agentPlan instanceof self ? $agentPlan : self::query()->findOrFail($agentPlan->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
