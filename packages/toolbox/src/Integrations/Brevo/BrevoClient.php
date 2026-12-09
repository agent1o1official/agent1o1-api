<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Brevo (formerly Sendinblue) API v3, with the API key in `api-key`. An
 * error is a `message` with a `code`.
 */
class BrevoClient extends ApiClient
{
    public function name(): string
    {
        return 'Brevo';
    }

    protected function baseUrl(): string
    {
        return 'https://api.brevo.com/v3';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('api-key', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? "HTTP {$response->status()}");
            $code = $response->json('code');

            return "{$name} error: {$message}".($code ? " ({$code})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Brevo: the API key was refused.')
            ->hint(429, 'Brevo is rate limiting the account; try again in a moment.');
    }

    /**
     * Null values are dropped; an empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
