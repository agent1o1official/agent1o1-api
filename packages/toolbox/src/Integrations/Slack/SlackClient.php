<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Slack's Web API with a bot or user token. Slack answers 200 to almost
 * everything and says whether a method worked in `ok`, with an `error` code
 * when it did not; the error names the method. With no token it sends
 * none, for `oauth.v2.access`, which takes the app's own credentials.
 */
class SlackClient extends ApiClient
{
    public function name(): string
    {
        return 'Slack';
    }

    protected function baseUrl(): string
    {
        return 'https://slack.com/api';
    }

    protected function credentialedHosts(): array
    {
        return ['files.slack.com', 'slack-files.com'];
    }

    protected function authentication(): Authentication
    {
        return $this->credentials->token === '' ? Authentication::none() : parent::authentication();
    }

    protected function acceptsJson(): bool
    {
        return false;
    }

    protected function isFailure(Response $response): bool
    {
        return $response->json('ok') !== true;
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(fn (string $name, string $message, string $hint, Response $response, string $path): string => "{$name} API error [".ltrim($path, '/').']: '.($response->json('error') ?? 'unknown_error'));
    }

    /**
     * Calls one Web API method: read methods by GET with their arguments in
     * the query, write methods by POST with a JSON body.
     *
     * @param  array<string, mixed>  $params
     */
    public function method(string $method, array $params = [], bool $post = false): Response
    {
        return $post ? $this->send('POST', '/'.$method, body: $params) : $this->send('GET', '/'.$method, $params);
    }
}
