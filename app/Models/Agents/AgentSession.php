<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\AgentSession as BaseAgentSession;
use App\Models\Channels\ChannelConversation;
use App\Models\Triggers\Trigger;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\AgentSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AgentSession extends BaseAgentSession
{
    /** @use HasFactory<AgentSessionFactory> */
    use HasFactory;

    /**
     * The app's own AgentSession for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseAgentSession $agentSession): self
    {
        return $agentSession instanceof self ? $agentSession : self::query()->findOrFail($agentSession->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * The trigger that started the session, when one did: set by
     * `TargetRunStarter`, read by `SendAgentReport`.
     *
     * @return BelongsTo<Trigger, $this>
     */
    public function trigger(): BelongsTo
    {
        return $this->belongsTo(Trigger::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The channel thread this conversation is carried on, for a session that
     * started outside the app (`origin` is not `web`).
     *
     * @return HasOne<ChannelConversation, $this>
     */
    public function channelConversation(): HasOne
    {
        return $this->hasOne(ChannelConversation::class, 'agent_session_id');
    }

    /**
     * @return HasMany<AgentMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AgentMessage::class);
    }
}
