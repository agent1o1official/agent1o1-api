<?php

namespace App\Services\Channels\Slack;

use Illuminate\Http\Request;

/**
 * Verifies that a request came from a Slack app (the platform's, or an
 * agent's own): Slack signs every events, interactivity and slash-command
 * request with the app's signing secret, and a timestamp older than five
 * minutes is a replay.
 */
class SlackSignature
{
    private const int MAX_AGE_SECONDS = 300;

    /**
     * @param  string|null  $secret  the app's signing secret; the platform app's when left out
     */
    public function verify(Request $request, ?string $secret = null): bool
    {
        $secret ??= (string) config('assistant.channels.slack.signing_secret');
        $timestamp = (string) $request->header('X-Slack-Request-Timestamp');
        $signature = (string) $request->header('X-Slack-Signature');

        if ($secret === '' || $timestamp === '' || $signature === '' || abs(time() - (int) $timestamp) > self::MAX_AGE_SECONDS) {
            return false;
        }

        return hash_equals('v0='.hash_hmac('sha256', "v0:{$timestamp}:{$request->getContent()}", $secret), $signature);
    }
}
