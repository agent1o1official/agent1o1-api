<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Resend, with a bearer API key. An error is a `message` with a `name`.
 */
class ResendClient extends ApiClient
{
    public function name(): string
    {
        return 'Resend';
    }

    protected function baseUrl(): string
    {
        return 'https://api.resend.com';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('message') ?? "HTTP {$response->status()}");
            $type = $response->json('name');

            return "{$name} error: {$message}".($type ? " ({$type})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Resend: the API key was refused or is limited to sending.')
            ->hint(403, 'The sending domain is not verified, or the key does not have access.')
            ->hint(429, 'Resend is rate limiting the account (a few requests a second); try again in a moment.');
    }

    /**
     * An empty body is `{}`; a list is sent as it is, and an object without
     * its null values.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : (array_is_list($body) ? $body : array_filter($body, fn (mixed $value): bool => $value !== null));
    }
}
