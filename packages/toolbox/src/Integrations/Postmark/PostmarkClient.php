<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;
use stdClass;

/**
 * Postmark, with a server token in `X-Postmark-Server-Token`, or for the
 * account-wide endpoints (stored as `scope: account`) an account token in
 * `X-Postmark-Account-Token`. An error is a `Message` with an `ErrorCode`.
 */
class PostmarkClient extends ApiClient
{
    public function name(): string
    {
        return 'Postmark';
    }

    protected function baseUrl(): string
    {
        return 'https://api.postmarkapp.com';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header($this->credentials->value('scope') === 'account' ? 'X-Postmark-Account-Token' : 'X-Postmark-Server-Token', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('Message') ?? "HTTP {$response->status()}");
            $code = $response->json('ErrorCode');

            return "{$name} error: {$message}".($code ? " (code {$code})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Postmark: the token was refused.')
            ->hint(429, 'Postmark is rate limiting the server; try again in a moment.');
    }

    /**
     * Null and empty values are dropped.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null && $value !== '');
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
