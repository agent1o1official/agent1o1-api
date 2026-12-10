<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentMemory as BaseAgentMemory;
use App\Models\User;
use Database\Factories\Agents\AgentMemoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentMemory extends BaseAgentMemory
{
    /** @use HasFactory<AgentMemoryFactory> */
    use HasFactory;

    /**
     * The app's own AgentMemory for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentMemory $agentMemory): self
    {
        return $agentMemory instanceof self ? $agentMemory : self::query()->findOrFail($agentMemory->getKey());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
