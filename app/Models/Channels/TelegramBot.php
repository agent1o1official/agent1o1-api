<?php

namespace App\Models\Channels;

use App\Contracts\Channels\ChannelConnection;
use App\Models\Agents\Agent;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\TelegramBotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An agent's own Telegram bot, made with @BotFather. Private chats with the
 * bot go to the agent; in groups, it answers when mentioned or replied to.
 */
#[Fillable(['workspace_id', 'agent_id', 'bot_id', 'bot_username', 'bot_token', 'webhook_secret', 'connected_at', 'created_by'])]
class TelegramBot extends Model implements ChannelConnection
{
    /** @use HasFactory<TelegramBotFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $hidden = ['bot_token', 'webhook_secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
            'webhook_secret' => 'encrypted',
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

    public function directMessagesGoToAgents(): bool
    {
        return true;
    }

    public function provesSenders(): bool
    {
        return true;
    }
}
