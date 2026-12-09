<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Telegram's Bot API: the bot token is part of every method's URL. Every
 * answer says whether it worked in `ok`, and a refusal has a `description`,
 * an `error_code` and, for a rate limit, how long to wait.
 */
class TelegramClient extends ApiClient
{
    public function name(): string
    {
        return 'Telegram';
    }

    protected function baseUrl(): string
    {
        return 'https://api.telegram.org/bot'.$this->credentials->token;
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    /**
     * The framework's message names the URL, and with it the token.
     */
    protected function unreachableMessage(ConnectionException $exception): string
    {
        return "Couldn't reach Telegram.";
    }

    protected function isFailure(Response $response): bool
    {
        return $response->json('ok') !== true;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $description = (string) ($response->json('description') ?? "HTTP {$response->status()}");
            $wait = $response->json('parameters.retry_after');

            return "{$name} error".($response->json('error_code') ? ' '.$response->json('error_code') : '').": {$description}".($wait ? " (try again in {$wait}s)" : '').'.';
        });
    }

    /**
     * Calls one Bot API method. A method with nothing to say (getMe,
     * getMyCommands) is asked for, not sent an empty body.
     *
     * @param  array<string, mixed>  $params
     */
    public function method(string $method, array $params = []): Response
    {
        return $params === [] ? $this->send('GET', '/'.$method) : $this->send('POST', '/'.$method, body: $params);
    }
}
