<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentAction as BaseAgentAction;
use App\Models\Runs\NodeRun;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentActionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentAction extends BaseAgentAction
{
    /** @use HasFactory<AgentActionFactory> */
    use HasFactory;

    /**
     * The app's own AgentAction for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentAction $agentAction): self
    {
        return $agentAction instanceof self ? $agentAction : self::query()->findOrFail($agentAction->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<NodeRun, $this>
     */
    public function nodeRun(): BelongsTo
    {
        return $this->belongsTo(NodeRun::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
