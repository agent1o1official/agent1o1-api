<?php

namespace App\Services\Channels\Hosted;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cloudflare Turnstile, in front of starting a conversation on a public
 * page: on when `channels.hosted.turnstile_secret` is set.
 */
class TurnstileVerifier
{
    private const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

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
            $response = Http::asForm()->timeout(10)->post(self::VERIFY_URL, array_filter([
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
