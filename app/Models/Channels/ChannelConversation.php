<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Agents\AgentSession;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\ChannelConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A thread on a channel and the agent conversation it continues. `context`
 * holds what replying needs; for Slack: `team_id`, `channel` and
 * `thread_ts`.
 */
#[Fillable(['workspace_id', 'deployment_id', 'agent_session_id', 'channel', 'connection_type', 'connection_id', 'thread_key', 'context', 'last_inbound_at'])]
class ChannelConversation extends Model
{
    /** @use HasFactory<ChannelConversationFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'context' => 'array',
            'queued_messages' => 'array',
            'last_inbound_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<ChannelDeployment, $this>
     */
    public function deployment(): BelongsTo
    {
        return $this->belongsTo(ChannelDeployment::class, 'deployment_id');
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'agent_session_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function connection(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<ChannelMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ChannelMessage::class, 'conversation_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOnConnection(Builder $query, Model $connection): void
    {
        $query->where('connection_type', $connection->getMorphClass())->where('connection_id', $connection->getKey());
    }
}
