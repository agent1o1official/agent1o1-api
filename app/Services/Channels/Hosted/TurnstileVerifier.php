<?php

namespace App\Services\Channels\Hosted;

use App\Integrations\Cloudflare\TurnstileClient;
use Throwable;

/**
 * Cloudflare Turnstile, in front of starting a conversation on a public
 * page: on when `channels.hosted.turnstile_secret` is set.
 */
class TurnstileVerifier
{
    public function enabled(): bool
    {
        return filled(config('channels.hosted.turnstile_secret'));
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = TurnstileClient::withToken('')->send('POST', '/siteverify', body: array_filter([
                'secret' => config('channels.hosted.turnstile_secret'),
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return $response->json('success') === true;
    }
}
