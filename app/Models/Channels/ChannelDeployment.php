<?php

namespace App\Models\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAvailability;
use Database\Factories\Channels\ChannelDeploymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An agent answering on a channel connection: as the default, in one
 * channel, or by name only. See the `channel_deployments` migration for what
 * `external_ref` holds per scope. On email it is the agent's address (local
 * part), on a hosted page its link's slug; both on the workspace itself as
 * the connection, and unique across all workspaces.
 */
#[Fillable(['workspace_id', 'agent_id', 'channel', 'connection_type', 'connection_id', 'scope', 'external_ref', 'external_name', 'settings', 'enabled', 'created_by'])]
class ChannelDeployment extends Model
{
    /** @use HasFactory<ChannelDeploymentFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'external_ref' => '',
        'enabled' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'scope' => DeploymentScope::class,
            'enabled' => 'boolean',
            'settings' => 'array',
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
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * The installed account it answers on: an `AssistantSlackInstall` for Slack.
     *
     * @return MorphTo<Model, $this>
     */
    public function connection(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ChannelConversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(ChannelConversation::class, 'deployment_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOnConnection(Builder $query, Model $connection): void
    {
        $query->where('connection_type', $connection->getMorphClass())->where('connection_id', $connection->getKey());
    }

    /**
     * Enabled, on an agent that still exists and isn't archived, on a
     * channel the platform hasn't paused for its workspace (coming soon,
     * disabled, or in beta without it). Plan rules are checked per message
     * (`ChannelAvailability::canReceive`).
     *
     * @param  Builder<self>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('enabled', true)->whereHas('agent');

        app(ChannelAvailability::class)->constrainReceiving($query);
    }
}
