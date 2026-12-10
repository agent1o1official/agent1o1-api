<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Agents\Agent;
use Database\Factories\Channels\AgentChannelLimitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The most credits an agent may spend in a calendar month answering on one
 * channel. Counted from the credits its turns there were charged.
 */
#[Fillable(['workspace_id', 'agent_id', 'channel', 'monthly_credits'])]
class AgentChannelLimit extends Model
{
    /** @use HasFactory<AgentChannelLimitFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'monthly_credits' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
