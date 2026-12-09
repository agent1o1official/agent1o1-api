<?php

namespace App\Services\Channels\Teams;

use Agent1o1\Toolbox\Integrations\Web\LinkClient;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Proves a request to the Teams messaging endpoint came from Microsoft's
 * Bot Framework, for this bot: the `Authorization: Bearer` JWT must be
 * signed (RS256) by one of Bot Framework's published keys, be issued by
 * Bot Framework, name this bot's app id as its audience, be within its
 * lifetime, and name the same service URL as the activity it carries.
 *
 * The keys come from Bot Framework's OpenID metadata and are cached for a
 * day; an unknown key id refreshes them once.
 */
class BotFrameworkAuth
{
    public const string OPENID_CONFIG = 'https://login.botframework.com/v1/.well-known/openidconfiguration';

    public const string ISSUER = 'https://api.botframework.com';

    private const string KEYS_COOLDOWN_CACHE = 'channels:teams:jwks:cooldown';

    private const int KEYS_COOLDOWN_SECONDS = 300;

    private const int KEYS_RETRY_SECONDS = 15;

    private const int LEEWAY_SECONDS = 300;

    private const string KEYS_CACHE = 'teams:botframework-keys';

    public function verify(?string $authorization, ?string $serviceUrl): bool
    {
        $appId = (string) config('channels.teams.app_id');

        if ($appId === '' || ! is_string($authorization) || ! str_starts_with($authorization, 'Bearer ')) {
            return false;
        }

        $parts = explode('.', substr($authorization, 7));

        if (count($parts) !== 3) {
            return false;
        }

        [$header, $claims] = [$this->decode($parts[0]), $this->decode($parts[1])];

        if (($header['alg'] ?? null) !== 'RS256' || ! isset($header['kid']) || $claims === null) {
            return false;
        }

        $certificate = $this->certificate((string) $header['kid']);
        $signature = $this->base64UrlDecode($parts[2]);

        if ($certificate === null || $signature === null || openssl_verify("{$parts[0]}.{$parts[1]}", $signature, $certificate, OPENSSL_ALGO_SHA256) !== 1) {
            return false;
        }

        $now = time();

        return ($claims['iss'] ?? null) === self::ISSUER
            && ($claims['aud'] ?? null) === $appId
            && (int) ($claims['exp'] ?? 0) + self::LEEWAY_SECONDS >= $now
            && (int) ($claims['nbf'] ?? 0) - self::LEEWAY_SECONDS <= $now
            && ($serviceUrl === null || ! isset($claims['serviceurl']) || rtrim((string) $claims['serviceurl'], '/') === rtrim($serviceUrl, '/'));
    }

    /**
     * The signing certificate (PEM) for `$kid`. When fetching the keys
     * fails, the fetch is tried again shortly, rather than every Teams
     * message being refused until the full cooldown has passed.
     */
    private function certificate(string $kid): ?string
    {
        $keys = Cache::get(self::KEYS_CACHE);

        // An unknown key id refetches Microsoft's keys (they rotate), but at
        // most once per cooldown: made-up key ids can't make every request
        // call out.
        if ((! is_array($keys) || ! isset($keys[$kid])) && Cache::add(self::KEYS_COOLDOWN_CACHE, true, self::KEYS_COOLDOWN_SECONDS)) {
            $fetched = $this->fetchKeys();

            if ($fetched !== []) {
                $keys = $fetched;
                Cache::put(self::KEYS_CACHE, $keys, now()->addDay());
            } else {
                Cache::put(self::KEYS_COOLDOWN_CACHE, true, self::KEYS_RETRY_SECONDS);
            }
        }

        $keys = is_array($keys) ? $keys : [];

        $x5c = $keys[$kid] ?? null;

        return $x5c === null ? null : "-----BEGIN CERTIFICATE-----\n".chunk_split($x5c, 64, "\n").'-----END CERTIFICATE-----';
    }

    /**
     * @return array<string, string> key id => base64 certificate
     */
    private function fetchKeys(): array
    {
        try {
            $links = LinkClient::withToken('')->withTimeout(10);
            $jwksUri = (string) $links->send('GET', self::OPENID_CONFIG)->json('jwks_uri');
            $keys = $jwksUri === '' ? [] : (array) $links->send('GET', $jwksUri)->json('keys');
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        return collect($keys)
            ->filter(fn (mixed $key): bool => is_array($key) && isset($key['kid'], $key['x5c'][0]))
            ->mapWithKeys(fn (array $key): array => [(string) $key['kid'] => (string) $key['x5c'][0]])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(string $part): ?array
    {
        $json = $this->base64UrlDecode($part);
        $decoded = $json === null ? null : json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function base64UrlDecode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/').str_repeat('=', (4 - strlen($value) % 4) % 4), true);

        return $decoded === false ? null : $decoded;
    }
}
