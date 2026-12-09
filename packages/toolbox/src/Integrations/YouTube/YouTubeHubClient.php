<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;

/**
 * The WebSub hub YouTube publishes channel feeds through. It takes form
 * posts, needs no account, and answers with no body.
 */
class YouTubeHubClient extends ApiClient
{
    public function name(): string
    {
        return 'YouTube';
    }

    protected function baseUrl(): string
    {
        return (string) config('triggers.push.google_youtube.hub_url');
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function acceptsJson(): bool
    {
        return false;
    }

    protected function timeout(): int
    {
        return 20;
    }
}
