<?php

namespace App\Models\Channels;

use App\Contracts\Channels\SlackWorkspace;
use App\Models\Agents\Agent;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\SlackAppConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An agent's own Slack app: its own name and avatar in Slack, DMs that go
 * straight to it, mentions in any channel it is invited to. Created pending
 * (so its webhook URLs exist for the app's manifest), connected once its bot
 * token and signing secret are pasted in.
 */
#[Fillable(['workspace_id', 'agent_id', 'slack_team_id', 'team_name', 'bot_user_id', 'bot_token', 'signing_secret', 'connected_at', 'created_by'])]
class SlackAppConnection extends Model implements SlackWorkspace
{
    /** @use HasFactory<SlackAppConnectionFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $hidden = ['bot_token', 'signing_secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
            'signing_secret' => 'encrypted',
            'connected_at' => 'datetime',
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
     * @return MorphMany<ChannelDeployment, $this>
     */
    public function deployments(): MorphMany
    {
        return $this->morphMany(ChannelDeployment::class, 'connection');
    }

    public function isConnected(): bool
    {
        return $this->connected_at !== null;
    }

    public function workspaceKey(): string
    {
        return $this->workspace_id;
    }

    /**
     * The app is the agent's alone: every DM is for it.
     */
    public function directMessagesGoToAgents(): bool
    {
        return true;
    }

    public function provesSenders(): bool
    {
        return false;
    }

    public function slackBotToken(): string
    {
        return (string) $this->bot_token;
    }

    public function slackBotUserId(): ?string
    {
        return $this->bot_user_id;
    }

    public function slackTeamId(): string
    {
        return (string) $this->slack_team_id;
    }

    public function slackSigningSecret(): string
    {
        return (string) $this->signing_secret;
    }
}
