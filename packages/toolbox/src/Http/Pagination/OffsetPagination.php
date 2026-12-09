<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * Pages are asked for by how many items to skip. A page shorter than asked
 * for is the last.
 */
final readonly class OffsetPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private string $offsetParam = 'offset',
        private ?string $itemsAt = 'data',
        private ?string $limitParam = 'limit',
        private ?int $pageSize = 100,
        private int $firstOffset = 0,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return [...$this->withPageSize($query, $remaining), $this->offsetParam => $this->firstOffset];
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        $count = count($this->items($response));
        $asked = $this->limitParam === null ? null : ($query[$this->limitParam] ?? null);

        if ($count === 0 || (is_int($asked) && $count < $asked)) {
            return null;
        }

        return new NextPage([...$this->withPageSize($query, $remaining), $this->offsetParam => (int) ($query[$this->offsetParam] ?? $this->firstOffset) + $count]);
    }
}
