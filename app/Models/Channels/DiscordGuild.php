<?php

namespace App\Models\Channels;

use App\Contracts\Channels\ChannelConnection;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\DiscordGuildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A Discord server the platform's Discord app was added to, linked to the
 * workspace whose admin added it.
 */
#[Fillable(['workspace_id', 'guild_id', 'name', 'installed_by'])]
class DiscordGuild extends Model implements ChannelConnection
{
    /** @use HasFactory<DiscordGuildFactory> */
    use HasFactory, HasUuids;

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

    public function directMessagesGoToAgents(): bool
    {
        return true;
    }

    public function provesSenders(): bool
    {
        return true;
    }
}
