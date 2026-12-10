<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Whether each channel is set up to work in this environment: the keys it
 * needs, the endpoints to give each platform, and the queue workers its
 * messages run on. Nothing is called out to: this reads configuration only,
 * so it is safe to run anywhere (`channels:doctor`, the admin's Channel
 * health page).
 */
class ChannelDoctor
{
    /**
     * @return list<array{channel: string, label: string, status: 'ok'|'off'|'incomplete', missing: list<string>, endpoints: array<string, string>, notes: list<string>}>
     */
    public function checks(): array
    {
        $api = rtrim((string) config('app.url'), '/');

        return [
            $this->check(Channel::Slack, [
                'ASSISTANT_SLACK_CLIENT_ID' => config('assistant.channels.slack.client_id'),
                'ASSISTANT_SLACK_CLIENT_SECRET' => config('assistant.channels.slack.client_secret'),
                'ASSISTANT_SLACK_SIGNING_SECRET' => config('assistant.channels.slack.signing_secret'),
            ], [
                'Event subscriptions' => "{$api}/api/hooks/assistant/slack/events",
                'Interactivity' => "{$api}/api/hooks/assistant/slack/interactions",
                'Slash command' => "{$api}/api/hooks/assistant/slack/commands",
                'OAuth redirect' => "{$api}/api/hooks/assistant/slack/oauth",
            ], ['Bot scopes: '.config('assistant.channels.slack.scopes')]),
            $this->check(Channel::Email, [
                'ASSISTANT_EMAIL_INBOUND_TOKEN' => config('assistant.channels.email.inbound_token'),
            ], [
                'Inbound webhook' => "{$api}/api/hooks/assistant/email?token=…",
            ], ['Mail for *@'.config('channels.email.domain').' must reach the inbound webhook (MX records on the provider).']),
            $this->check(Channel::Hosted, [], [], [config('channels.hosted.turnstile_secret')
                ? 'Turnstile is on: the web app needs VITE_TURNSTILE_SITE_KEY.'
                : 'Turnstile is off (TURNSTILE_SECRET_KEY empty): pages are only rate-limited.']),
            $this->check(Channel::Teams, [
                'TEAMS_APP_ID' => config('channels.teams.app_id'),
                'TEAMS_APP_PASSWORD' => config('channels.teams.app_password'),
            ], [
                'Messaging endpoint' => "{$api}/api/hooks/channels/teams",
            ], ['Token tenant: '.config('channels.teams.token_tenant')]),
            $this->check(Channel::Discord, [
                'DISCORD_APPLICATION_ID' => config('channels.discord.application_id'),
                'DISCORD_PUBLIC_KEY' => config('channels.discord.public_key'),
                'DISCORD_BOT_TOKEN' => config('channels.discord.bot_token'),
                'DISCORD_CLIENT_SECRET' => config('channels.discord.client_secret'),
            ], [
                'Interactions endpoint' => "{$api}/api/hooks/channels/discord",
                'OAuth redirect' => "{$api}/api/hooks/channels/discord/oauth",
            ], ['Run `php artisan channels:discord-commands` after changing the commands.']),
            $this->check(Channel::Telegram, [], [], ['Each agent brings its own bot token; webhooks are set when it connects.']),
            $this->check(Channel::Whatsapp, [], [], ['Each agent brings its own Meta app; the webhook URL and verify token are shown when it starts.']),
        ];
    }

    /**
     * Problems shared by every channel: queues and storage.
     *
     * @return list<string>
     */
    public function platformProblems(): array
    {
        $problems = [];
        $supervisor = config('horizon.defaults.supervisor-channels');

        if (! is_array($supervisor) || array_diff(['channels-inbound', 'channels-outbound'], (array) ($supervisor['queue'] ?? [])) !== []) {
            $problems[] = 'Horizon has no supervisor for the channels-inbound and channels-outbound queues.';
        }

        if (! Str::startsWith((string) config('app.url'), 'https://') && app()->isProduction()) {
            $problems[] = 'APP_URL is not https: Slack, Teams, Discord, Telegram and Meta only call https endpoints.';
        }

        foreach (['channel_deployments', 'channel_messages', 'agent_channel_limits'] as $table) {
            if (! Schema::hasTable($table)) {
                $problems[] = "The {$table} table is missing: run the migrations.";
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, mixed>  $keys  env name => configured value
     * @param  array<string, string>  $endpoints
     * @param  list<string>  $notes
     * @return array{channel: string, label: string, status: 'ok'|'off'|'incomplete', missing: list<string>, endpoints: array<string, string>, notes: list<string>}
     */
    private function check(Channel $channel, array $keys, array $endpoints, array $notes = []): array
    {
        $missing = array_keys(array_filter($keys, fn (mixed $value): bool => blank($value)));

        return [
            'channel' => $channel->value,
            'label' => $channel->label(),
            'status' => match (true) {
                $missing === [] => 'ok',
                count($missing) === count($keys) => 'off',
                default => 'incomplete',
            },
            'missing' => $missing,
            'endpoints' => $endpoints,
            'notes' => $notes,
        ];
    }
}
