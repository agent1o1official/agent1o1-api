<?php

namespace App\Models\Assistant;

use App\Contracts\Channels\SlackWorkspace;
use App\Models\Channels\ChannelDeployment;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * The platform's Slack app installed in one Slack workspace, linked to the
 * agent1o1 workspace whose members it answers: the assistant in DMs, and
 * the agents deployed on it (`ChannelDeployment`) in channels and threads.
 * `scopes` is what Slack granted, comma-separated.
 */
#[Fillable(['slack_team_id', 'team_name', 'bot_token', 'bot_user_id', 'workspace_id', 'installed_by', 'scopes'])]
class AssistantSlackInstall extends Model implements SlackWorkspace
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $hidden = ['bot_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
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
     * @return MorphMany<ChannelDeployment, $this>
     */
    public function deployments(): MorphMany
    {
        return $this->morphMany(ChannelDeployment::class, 'connection');
    }

    public function workspaceKey(): string
    {
        return $this->workspace_id;
    }

    /**
     * DMs are the assistant's, except those that name an agent.
     */
    public function directMessagesGoToAgents(): bool
    {
        return false;
    }

    public function provesSenders(): bool
    {
        return true;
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
        return $this->slack_team_id;
    }

    public function slackSigningSecret(): string
    {
        return (string) config('assistant.channels.slack.signing_secret');
    }

    /**
     * The scopes agents need that this install wasn't granted: an install
     * made before agents could answer in Slack has to be reinstalled.
     *
     * @return list<string>
     */
    public function missingAgentScopes(): array
    {
        $granted = array_map('trim', explode(',', (string) $this->scopes));
        $needed = array_map('trim', explode(',', (string) config('assistant.channels.slack.agent_scopes')));

        return array_values(array_diff(array_filter($needed), $granted));
    }
}
