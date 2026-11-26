<?php

namespace App\Models\Channels;

use App\Contracts\Channels\ChannelConnection;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\TeamsTenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A Microsoft 365 organisation (Teams tenant) the platform's Teams bot
 * answers in, linked to one workspace with a code from the app.
 * `service_url` is where Teams last said to send replies.
 */
#[Fillable(['workspace_id', 'tenant_id', 'service_url', 'connected_by'])]
class TeamsTenant extends Model implements ChannelConnection
{
    /** @use HasFactory<TeamsTenantFactory> */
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
