<?php

namespace App\Models\Channels;

use App\Contracts\Channels\ChannelConnection;
use App\Models\Agents\Agent;
use App\Models\Workspaces\Workspace;
use Database\Factories\Channels\WhatsAppNumberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An agent's own WhatsApp Business number, on Meta's WhatsApp Cloud API.
 * Every chat with the number goes to the agent. Pending until its phone
 * number id, access token and app secret are pasted in.
 */
#[Fillable(['workspace_id', 'agent_id', 'phone_number_id', 'display_phone', 'verified_name', 'access_token', 'app_secret', 'verify_token', 'connected_at', 'created_by', 'template_name', 'template_language'])]
class WhatsAppNumber extends Model implements ChannelConnection
{
    /** @use HasFactory<WhatsAppNumberFactory> */
    use HasFactory, HasUuids;

    protected $table = 'whatsapp_numbers';

    /**
     * @var list<string>
     */
    protected $hidden = ['access_token', 'app_secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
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
        return false;
    }
}
