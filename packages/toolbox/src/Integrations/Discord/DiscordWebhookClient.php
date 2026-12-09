<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * A Discord channel webhook, called by its full URL: the URL is the secret,
 * so no account is needed. A deleted webhook answers 404.
 */
class DiscordWebhookClient extends ApiClient
{
    public function name(): string
    {
        return 'Discord';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(fn (string $name, string $message, string $hint, Response $response): string => "{$name} error: ".($response->json('message') ?? "HTTP {$response->status()}").($response->status() === 404 ? '. The webhook was deleted: create a new one.' : '.'));
    }
}
