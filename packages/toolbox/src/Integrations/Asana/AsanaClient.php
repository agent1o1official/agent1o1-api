<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\Pagination\CursorPagination;
use Agent1o1\Toolbox\Http\Pagination\Pagination;

/**
 * Asana's REST API. The personal access token or OAuth token goes in a bearer
 * header; a request body and a reply are wrapped in `data`, the query takes
 * booleans as the words `true` and `false`, and lists page with
 * `next_page.offset`, at most 100 to a page.
 */
class AsanaClient extends ApiClient
{
    public function name(): string
    {
        return 'Asana';
    }

    protected function baseUrl(): string
    {
        return 'https://app.asana.com/api/1.0';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::named('errors.0.message')
            ->hint(401, 'Reconnect Asana: the token was refused.')
            ->hint(402, 'This needs a paid Asana plan.')
            ->hint(429, 'Asana is rate limiting the account; try again in a moment.');
    }

    protected function pagination(): Pagination
    {
        return new CursorPagination(cursorParam: 'offset', nextCursorAt: 'next_page.offset', itemsAt: 'data', limitParam: 'limit', pageSize: 100);
    }

    /**
     * Null values are dropped and booleans become `true` and `false`.
     */
    protected function encodeQuery(array $query): array
    {
        return array_map(
            fn (mixed $value): mixed => is_bool($value) ? ($value ? 'true' : 'false') : $value,
            parent::encodeQuery($query),
        );
    }

    /**
     * Wrapped in `data`, with null values dropped; an empty body is still an object.
     */
    protected function encodeBody(array $body): array
    {
        return ['data' => (object) array_filter($body, fn (mixed $value): bool => $value !== null)];
    }
}
