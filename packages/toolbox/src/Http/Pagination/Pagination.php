<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * How an API splits a list into pages.
 */
interface Pagination
{
    /**
     * The query for the first page.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function firstPage(array $query, int $remaining): array;

    /**
     * The page's items.
     *
     * @return list<array<string, mixed>>
     */
    public function items(Response $response): array;

    /**
     * The next page, or null when this was the last.
     *
     * @param  array<string, mixed>  $query  the query this page was asked for with
     */
    public function nextPage(Response $response, array $query, int $remaining): ?NextPage;
}
