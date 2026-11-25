<?php

namespace App\Http\Resources\Api\Internal\V1\Channels;

use App\Enums\Channels\DeploymentScope;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ChannelDeployment
 */
class ChannelDeploymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'agent_id' => $this->agent_id,
            'channel' => $this->channel->value,
            'scope' => $this->scope->value,
            // The Slack channel's id and name; nothing for the other scopes.
            'external_ref' => $this->scope === DeploymentScope::Channel ? $this->external_ref : null,
            'external_name' => $this->scope === DeploymentScope::Channel ? $this->external_name : null,
            'enabled' => $this->enabled,
            'conversations_count' => $this->whenCounted('conversations'),
            'last_conversation_at' => $this->whenAggregated('conversations', 'last_inbound_at', 'max'),
            'created_at' => $this->created_at,
        ];
    }
}
