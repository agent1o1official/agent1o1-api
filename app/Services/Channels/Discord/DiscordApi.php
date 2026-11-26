<?php

namespace App\Services\Channels\Discord;

use App\Services\Channels\ChannelApiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The Discord API calls agents need: as the bot (posting in channels and
 * threads, starting threads, listing a server's channels) and through an
 * interaction's own webhook (its first reply, edited within 15 minutes).
 */
class DiscordApi
{
    public const string BASE = 'https://discord.com/api/v10/';

    public const int MAX_CONTENT = 2000;

    /**
     * Edits an interaction's reply (`@original`, or a follow-up by id).
     *
     * @param  array<string, mixed>  $message
     * @return string the message's id
     */
    public function editInteractionReply(string $interactionToken, array $message, string $messageId = '@original'): string
    {
        return (string) $this->call(null, 'patch', 'webhooks/'.config('channels.discord.application_id')."/{$interactionToken}/messages/{$messageId}", $message)->json('id');
    }

    /**
     * @param  array<string, mixed>  $message
     * @return string the message's id
     */
    public function postMessage(string $channelId, array $message): string
    {
        return (string) $this->call($this->botToken(), 'post', "channels/{$channelId}/messages", $message)->json('id');
    }

    /**
     * Starts a public thread on a message; returns the thread's channel id.
     */
    public function startThread(string $channelId, string $messageId, string $name): string
    {
        return (string) $this->call($this->botToken(), 'post', "channels/{$channelId}/messages/{$messageId}/threads", [
            'name' => mb_substr($name, 0, 100),
            'auto_archive_duration' => 1440,
        ])->json('id');
    }

    /**
     * The server's text channels, by position.
     *
     * @return list<array{id: string, name: string}>
     */
    public function textChannels(string $guildId): array
    {
        return collect($this->call($this->botToken(), 'get', "guilds/{$guildId}/channels")->json() ?? [])
            ->filter(fn (mixed $channel): bool => is_array($channel) && in_array($channel['type'] ?? null, [0, 5], true))
            ->sortBy('position')
            ->map(fn (array $channel): array => ['id' => (string) $channel['id'], 'name' => (string) $channel['name']])
            ->values()
            ->all();
    }

    /**
     * Exchanges an "Add to Discord" code; returns the server it was added to.
     *
     * @return array{id: string, name: string|null}|null
     */
    public function guildFromInstallCode(string $code, string $redirectUri): ?array
    {
        $response = Http::asForm()->timeout(15)->post(self::BASE.'oauth2/token', [
            'client_id' => config('channels.discord.application_id'),
            'client_secret' => config('channels.discord.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        $guildId = $response->json('guild.id');

        return $response->successful() && is_string($guildId) ? ['id' => $guildId, 'name' => $response->json('guild.name')] : null;
    }

    /**
     * Replaces the app's global slash commands with `$commands`.
     *
     * @param  list<array<string, mixed>>  $commands
     */
    public function registerCommands(array $commands): void
    {
        $this->call($this->botToken(), 'put', 'applications/'.config('channels.discord.application_id').'/commands', $commands);
    }

    /**
     * @param  array<string, mixed>|list<array<string, mixed>>  $body
     */
    private function call(?string $botToken, string $method, string $path, array $body = []): Response
    {
        $request = Http::timeout(15)->asJson()->withHeaders(array_filter(['Authorization' => $botToken === null ? null : "Bot {$botToken}"]));

        $response = $method === 'get' ? $request->get(self::BASE.$path) : $request->{$method}(self::BASE.$path, $body);

        if ($response->status() === 429) {
            throw new ChannelApiException('discord', $path, 'ratelimited', max(1, (int) ceil((float) $response->json('retry_after', 1))));
        }

        if ($response->failed()) {
            throw new ChannelApiException('discord', $path, "http_{$response->status()}");
        }

        return $response;
    }

    private function botToken(): string
    {
        return (string) config('channels.discord.bot_token');
    }
}
