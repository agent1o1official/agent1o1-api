<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * The next page starts after the last item's id, while the response says
 * there is more (Stripe's `starting_after` and `has_more`).
 */
final readonly class StartingAfterPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private string $afterParam = 'starting_after',
        private string $hasMoreAt = 'has_more',
        private string $idKey = 'id',
        private ?string $itemsAt = 'data',
        private ?string $limitParam = 'limit',
        private ?int $pageSize = 100,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return $this->withPageSize($query, $remaining);
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        $items = $this->items($response);
        $last = $items === [] ? null : ($items[array_key_last($items)][$this->idKey] ?? null);

        if ($response->json($this->hasMoreAt) !== true || ! is_scalar($last)) {
            return null;
        }

        return new NextPage([...$this->withPageSize($query, $remaining), $this->afterParam => (string) $last]);
    }
}
