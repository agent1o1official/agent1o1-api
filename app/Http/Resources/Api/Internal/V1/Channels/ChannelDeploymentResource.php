<?php

namespace App\Http\Resources\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Models\Channels\ChannelDeployment;
use App\Services\Channels\ChannelAvailability;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Hosted\HostedPages;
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
            // Which account it answers on: `slack_install` (the shared Slack
            // app), `slack_app` (the agent's own), `teams_tenant`,
            // `discord_guild`, or `workspace` for email and pages.
            'via' => $this->connection_type,
            // The place: a Slack channel's id (and name), an email address's
            // local part or a page's link; nothing for Slack's other scopes.
            'external_ref' => $this->scope === DeploymentScope::Channel ? $this->external_ref : null,
            'external_name' => $this->scope === DeploymentScope::Channel && $this->channel === Channel::Slack ? $this->external_name : null,
            // The agent's address, for email; the page's link and settings
            // (never its password), for a hosted page.
            'address' => $this->channel === Channel::Email ? app(AgentEmailAddresses::class)->address($this->external_ref) : null,
            'slug' => $this->channel === Channel::Hosted ? $this->external_ref : null,
            'url' => $this->channel === Channel::Hosted ? app(HostedPages::class)->url($this->external_ref) : null,
            'settings' => $this->channel === Channel::Hosted ? $this->publicSettings() : null,
            // Whether the plan lets the page hide its badge: without it the
            // badge shows whatever `settings.show_branding` says.
            'branding' => $this->channel === Channel::Hosted ? ['can_remove' => app(HostedPages::class)->canRemoveBranding($this->resource)] : null,
            'enabled' => $this->enabled,
            // The platform has paused the channel for this workspace (coming
            // soon, disabled, beta, or not on its plan): kept, but silent.
            'platform_paused' => ! app(ChannelAvailability::class)->canReceive($this->resource),
            'conversations_count' => $this->whenCounted('conversations'),
            'last_conversation_at' => $this->whenAggregated('conversations', 'last_inbound_at', 'max'),
            'created_at' => $this->created_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publicSettings(): array
    {
        $settings = $this->settings ?? [];

        return [
            'title' => $settings['title'] ?? null,
            'greeting' => $settings['greeting'] ?? null,
            'has_password' => filled($settings['password_hash'] ?? null),
            'allow_actions' => (bool) ($settings['allow_actions'] ?? false),
            'allow_attachments' => (bool) ($settings['allow_attachments'] ?? true),
            'daily_message_limit' => $settings['daily_message_limit'] ?? null,
            'show_branding' => (bool) ($settings['show_branding'] ?? true),
        ];
    }
}
