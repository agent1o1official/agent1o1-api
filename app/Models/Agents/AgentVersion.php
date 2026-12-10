<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentVersion as BaseAgentVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentVersion extends BaseAgentVersion
{
    /**
     * The app's own AgentVersion for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentVersion $agentVersion): self
    {
        return $agentVersion instanceof self ? $agentVersion : self::query()->findOrFail($agentVersion->getKey());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
