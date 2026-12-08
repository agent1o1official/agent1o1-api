<?php

namespace App\Services\Channels\Slack;

use App\Models\Channels\SlackAppConnection;
use Illuminate\Support\Str;

/**
 * The Slack app manifest for an agent's own Slack app: paste it into
 * "Create New App → From an app manifest" and the app comes with the
 * agent's name, the scopes and events agents need, and this connection's
 * webhook URLs filled in. The app also shows in Slack's Agents panel
 * (`assistant_view`), where a chat with it is a DM thread with the agent,
 * previews links to the app (`unfurl_domains`), can put long answers in
 * canvases, and offers "Ask <agent>" as a Workflow Builder step
 * (`functions`).
 */
class SlackAppManifest
{
    public const array BOT_SCOPES = [
        'app_mentions:read', 'assistant:write', 'canvases:write', 'channels:history', 'channels:read', 'chat:write', 'files:read', 'groups:history',
        'groups:read', 'im:history', 'im:read', 'im:write', 'links:read', 'links:write', 'reactions:write', 'users:read', 'users:read.email',
    ];

    public const array BOT_EVENTS = [
        'app_mention', 'assistant_thread_context_changed', 'assistant_thread_started', 'function_executed', 'link_shared', 'message.channels',
        'message.groups', 'message.im',
    ];

    /**
     * @return array{events: string, interactions: string}
     */
    public function urls(SlackAppConnection $connection): array
    {
        return [
            'events' => route('hooks.slack-apps.events', $connection),
            'interactions' => route('hooks.slack-apps.interactions', $connection),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function for(SlackAppConnection $connection): array
    {
        $name = Str::limit($connection->agent->name, 35, '');
        $urls = $this->urls($connection);
        $description = Str::limit((string) ($connection->agent->description ?: "{$name}, an AI agent."), 140);
        $domain = SlackLinkPreviews::domain();

        return [
            'display_information' => [
                'name' => $name,
                'description' => $description,
            ],
            'features' => array_filter([
                'app_home' => ['messages_tab_enabled' => true, 'messages_tab_read_only_enabled' => false],
                'bot_user' => ['display_name' => Str::limit(Str::slug($name) ?: 'agent', 80, ''), 'always_online' => true],
                'assistant_view' => ['assistant_description' => $description],
                'unfurl_domains' => $domain === null ? null : [$domain],
            ], fn (?array $feature): bool => $feature !== null),
            'functions' => SlackWorkflowSteps::definitions($name),
            'oauth_config' => ['scopes' => ['bot' => self::BOT_SCOPES]],
            'settings' => [
                'event_subscriptions' => ['request_url' => $urls['events'], 'bot_events' => self::BOT_EVENTS],
                'interactivity' => ['is_enabled' => true, 'request_url' => $urls['interactions']],
                // Workflow Builder lists an app's steps only when it is
                // org-ready and its steps run on its own servers.
                'org_deploy_enabled' => true,
                'function_runtime' => 'remote',
                'socket_mode_enabled' => false,
                'token_rotation_enabled' => false,
            ],
        ];
    }
}
