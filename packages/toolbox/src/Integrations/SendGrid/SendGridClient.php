<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Twilio SendGrid API v3, with a bearer API key. An error is a list of
 * `errors`, the first one's `message` and `field` worded.
 */
class SendGridClient extends ApiClient
{
    public function name(): string
    {
        return 'SendGrid';
    }

    protected function baseUrl(): string
    {
        return 'https://api.sendgrid.com/v3';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $first = (array) ($response->json('errors.0') ?? []);
            $message = (string) ($first['message'] ?? "HTTP {$response->status()}");
            $field = $first['field'] ?? null;

            return "{$name} error: {$message}".($field ? " ({$field})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect SendGrid: the API key was refused.')
            ->hint(403, 'The API key does not have the access this needs; edit its permissions in SendGrid.')
            ->hint(429, 'SendGrid is rate limiting the account; try again in a moment.');
    }

    /**
     * Null values are dropped; an empty body is `{}`.
     */
    protected function encodeBody(array $body): array|object
    {
        return $body === [] ? new stdClass : array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
