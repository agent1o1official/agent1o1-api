<?php

namespace App\Services\Channels\Teams;

use Agent1o1\Toolbox\Integrations\MicrosoftTeams\BotFrameworkClient;
use Agent1o1\Toolbox\Integrations\MicrosoftTeams\MicrosoftLoginClient;
use App\Services\Channels\ChannelApiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;

/**
 * The Bot Framework Connector API, as the platform's Teams bot: post and
 * edit messages in a conversation, and look up who someone is. Calls go to
 * the `serviceUrl` Teams sent with the conversation, with a token from the
 * bot's own credentials (cached until shortly before it expires).
 */
class TeamsConnector
{
    private const string TOKEN_CACHE = 'teams:bot-token';

    /**
     * @param  array<string, mixed>  $activity
     * @return string the posted activity's id
     */
    public function send(string $serviceUrl, string $conversationId, array $activity): string
    {
        return (string) $this->call('post', $serviceUrl, 'v3/conversations/'.rawurlencode($conversationId).'/activities', $activity)->json('id');
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    public function update(string $serviceUrl, string $conversationId, string $activityId, array $activity): void
    {
        $this->call('put', $serviceUrl, 'v3/conversations/'.rawurlencode($conversationId).'/activities/'.rawurlencode($activityId), [...$activity, 'id' => $activityId]);
    }

    /**
     * Who `$userId` is in the conversation: their email (or sign-in name)
     * and display name.
     *
     * @return array{email: string|null, name: string|null}|null
     */
    public function member(string $serviceUrl, string $conversationId, string $userId): ?array
    {
        try {
            $response = $this->call('get', $serviceUrl, 'v3/conversations/'.rawurlencode($conversationId).'/members/'.rawurlencode($userId));
        } catch (ChannelApiException $e) {
            if ($e->isRateLimited()) {
                throw $e;
            }

            return null;
        }

        return [
            'email' => $response->json('email') ?: $response->json('userPrincipalName'),
            'name' => $response->json('name'),
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function call(string $method, string $serviceUrl, string $path, array $body = []): Response
    {
        $response = BotFrameworkClient::withToken($this->token(), ['service_url' => $serviceUrl])
            ->withTimeout(15)
            ->send(strtoupper($method), '/'.$path, body: $method === 'get' ? null : $body);

        if ($response->status() === 429) {
            throw new ChannelApiException('teams', $path, 'ratelimited', max(1, (int) $response->header('Retry-After')));
        }

        if ($response->failed()) {
            throw new ChannelApiException('teams', $path, "http_{$response->status()}");
        }

        return $response;
    }

    private function token(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = MicrosoftLoginClient::withToken('')->withTimeout(15)->send('POST', '/'.config('channels.teams.token_tenant').'/oauth2/v2.0/token', body: [
            'grant_type' => 'client_credentials',
            'client_id' => config('channels.teams.app_id'),
            'client_secret' => config('channels.teams.app_password'),
            'scope' => 'https://api.botframework.com/.default',
        ]);

        $token = (string) $response->json('access_token');

        if ($token === '') {
            throw new ChannelApiException('teams', 'token', (string) ($response->json('error') ?? "http_{$response->status()}"));
        }

        Cache::put(self::TOKEN_CACHE, $token, now()->addSeconds(max(60, (int) $response->json('expires_in', 3600) - 300)));

        return $token;
    }
}
