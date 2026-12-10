<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentEvalRun as BaseAgentEvalRun;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentEvalRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentEvalRun extends BaseAgentEvalRun
{
    /** @use HasFactory<AgentEvalRunFactory> */
    use HasFactory;

    /**
     * The app's own AgentEvalRun for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentEvalRun $agentEvalRun): self
    {
        return $agentEvalRun instanceof self ? $agentEvalRun : self::query()->findOrFail($agentEvalRun->getKey());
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
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
