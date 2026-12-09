<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\QueryString;
use Illuminate\Http\Client\Response;

/**
 * ClickUp API v2. The token goes in `Authorization` as it is, with no
 * scheme; lists in the query are repeated as `ids[]=a&ids[]=b`; an error is
 * `err` with an `ECODE`.
 */
class ClickUpClient extends ApiClient
{
    public function name(): string
    {
        return 'ClickUp';
    }

    protected function baseUrl(): string
    {
        return 'https://api.clickup.com/api/v2';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('Authorization', $this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $message = (string) ($response->json('err') ?? $response->json('error') ?? "HTTP {$response->status()}");
            $code = $response->json('ECODE');

            return "{$name} error: {$message}".($code ? " ({$code})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect ClickUp: the token was refused.')
            ->hint(429, 'ClickUp is rate limiting the account (100 requests a minute); try again in a moment.');
    }

    protected function queryString(array $query): string
    {
        return QueryString::repeatedBrackets($query);
    }

    /**
     * Null values are dropped; an empty body is still an object.
     */
    protected function encodeBody(array $body): array|object
    {
        return (object) array_filter($body, fn (mixed $value): bool => $value !== null);
    }
}
