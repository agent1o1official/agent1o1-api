<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * The Discord API as a bot: the token in a `Bot` authorization header, and
 * the bot's own User-Agent, which Discord asks for. An error is a `message`
 * with a numeric `code`.
 */
class DiscordClient extends ApiClient
{
    public const string JSON = 'application/json';

    public function name(): string
    {
        return 'Discord';
    }

    protected function baseUrl(): string
    {
        return 'https://discord.com/api/v10';
    }

    protected function authentication(): Authentication
    {
        return Authentication::headers([
            'Authorization' => 'Bot '.$this->credentials->token,
            'User-Agent' => 'DiscordBot ('.config('app.url').', 1.0)',
        ]);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? "HTTP {$response->status()}");
            $code = $response->json('code');

            return "{$name} error: {$message}".($code ? " (code {$code})" : '').'.'.($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect the Discord bot: its token was refused.')
            ->hint(403, 'Give the bot that permission in the server (or the channel).')
            ->hint(429, 'Discord is rate limiting the bot; try again in a moment.');
    }

    /**
     * An empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : $body;
    }
}
