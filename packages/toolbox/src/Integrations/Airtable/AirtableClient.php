<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\QueryString;
use Illuminate\Http\Client\Response;

/**
 * Airtable's Web API, with a personal access token. Lists in the query are
 * repeated as `fields[]=a&fields[]=b`; an error is `error` (a string, or a
 * `type` and `message`).
 */
class AirtableClient extends ApiClient
{
    public function name(): string
    {
        return 'Airtable';
    }

    protected function baseUrl(): string
    {
        return 'https://api.airtable.com/v0';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::custom(function (string $name, string $message, string $hint, Response $response): string {
            $error = $response->json('error');
            $message = is_array($error) ? (string) ($error['message'] ?? $error['type'] ?? "HTTP {$response->status()}") : (string) ($error ?? "HTTP {$response->status()}");
            $type = is_array($error) ? ($error['type'] ?? null) : null;

            return "{$name} error: {$message}".($type ? " ({$type})" : '').(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}");
        })
            ->hint(401, 'Reconnect Airtable: the token was refused.')
            ->hint(403, 'The token does not have access to this base or this scope: edit it at airtable.com/create/tokens.')
            ->hint(429, 'Airtable allows 5 requests a second per base; try again in a moment.');
    }

    protected function queryString(array $query): string
    {
        return QueryString::repeatedBrackets($query);
    }
}
