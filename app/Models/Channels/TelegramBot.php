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
 * bot go to the agent; in groups, it answers when mentioned or replied to,
 * unless `answers_groups` is off. `chats` are the groups and channels it
 * was added to, where a scheduled agent can post (`TriggerChannelPosts`).
 */
#[Fillable(['workspace_id', 'agent_id', 'bot_id', 'bot_username', 'bot_token', 'webhook_secret', 'answers_groups', 'chats', 'connected_at', 'created_by'])]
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
            'answers_groups' => 'boolean',
            'chats' => 'array',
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

    /**
     * Records that the bot is in a group or channel now, or no longer.
     *
     * @param  array{id: string, title: string, type: string}  $chat
     */
    public function rememberChat(array $chat, bool $isMember): void
    {
        $chats = collect($this->chats ?? [])->reject(fn (array $known): bool => (string) $known['id'] === $chat['id']);

        $this->forceFill(['chats' => ($isMember ? $chats->push($chat) : $chats)->sortBy('title')->values()->all()])->save();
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
