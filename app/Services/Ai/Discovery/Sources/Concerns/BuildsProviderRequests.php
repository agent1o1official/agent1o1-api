<?php

namespace App\Services\Ai\Discovery\Sources\Concerns;

use App\Integrations\AiProviders\AiProviderClient;

/**
 * The HTTP side of a model list: one way to send a key (the same three
 * styles `AiProviderKeyChecker` uses) and a hard cap on pages followed.
 * Gemini's key goes in its `x-goog-api-key` header rather than `?key=`, so
 * it can never end up in a logged URL or an exception message.
 */
trait BuildsProviderRequests
{
    /**
     * @param  'bearer'|'anthropic'|'gemini'|'api-key'|'none'  $auth
     */
    protected function request(string $auth, ?string $key): AiProviderClient
    {
        return AiProviderClient::using($auth, $key, $this->label())
            ->withTimeout((int) config('model_discovery.http_timeout', 20));
    }

    protected function maxPages(): int
    {
        return max(1, (int) config('model_discovery.max_pages', 50));
    }
}
