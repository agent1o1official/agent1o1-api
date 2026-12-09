<?php

namespace Agent1o1\ApiClient\Tests\Fixtures;

use Agent1o1\ApiClient\ApiClient;
use Agent1o1\ApiClient\Errors\ErrorFormat;
use Agent1o1\ApiClient\Pagination\CursorPagination;
use Agent1o1\ApiClient\Pagination\Pagination;

/**
 * A plain bearer-token API with a cursor and hints, as most providers are.
 */
class ExampleClient extends ApiClient
{
    public function name(): string
    {
        return 'Example';
    }

    protected function baseUrl(): string
    {
        return 'https://api.example.test/v1';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::named('errors.0.message')
            ->hint(401, 'Reconnect Example.')
            ->hint(402, 'This needs a paid plan.');
    }

    protected function pagination(): Pagination
    {
        return new CursorPagination(cursorParam: 'cursor', nextCursorAt: 'meta.next', itemsAt: 'data', limitParam: 'limit', pageSize: 2);
    }
}
