<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * Pages are asked for by number. The last page is the one that says there
 * is no more (`hasMoreAt`), or, when the API doesn't say, a short one.
 */
final readonly class PageNumberPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private string $pageParam = 'page',
        private ?string $itemsAt = 'data',
        private ?string $limitParam = 'per_page',
        private ?int $pageSize = 100,
        private int $firstPage = 1,
        private ?string $hasMoreAt = null,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return [...$this->withPageSize($query, $remaining), $this->pageParam => $this->firstPage];
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        $count = count($this->items($response));

        if ($this->hasMoreAt !== null) {
            $more = (bool) $response->json($this->hasMoreAt);
        } else {
            $asked = $this->limitParam === null ? null : ($query[$this->limitParam] ?? null);
            $more = $count > 0 && (! is_int($asked) || $count >= $asked);
        }

        return $more
            ? new NextPage([...$this->withPageSize($query, $remaining), $this->pageParam => (int) ($query[$this->pageParam] ?? $this->firstPage) + 1])
            : null;
    }
}
