<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * Shared by the pagination styles: the items at a path, and the page size
 * to ask for.
 */
trait ReadsItems
{
    /**
     * @return list<array<string, mixed>>
     */
    public function items(Response $response): array
    {
        $items = $this->itemsAt === null ? $response->json() : $response->json($this->itemsAt);

        return array_values(array_filter((array) ($items ?? []), 'is_array'));
    }

    /**
     * The page size to ask for, never more than are still wanted.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function withPageSize(array $query, int $remaining): array
    {
        if ($this->limitParam === null) {
            return $query;
        }

        return [...$query, $this->limitParam => $this->pageSize === null ? $remaining : min($this->pageSize, $remaining)];
    }
}
