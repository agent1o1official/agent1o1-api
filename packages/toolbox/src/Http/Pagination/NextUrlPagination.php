<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * The response carries the full URL of the next page (`links.next`,
 * `@odata.nextLink`).
 */
final readonly class NextUrlPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private string $nextUrlAt,
        private ?string $itemsAt = 'data',
        private ?string $limitParam = null,
        private ?int $pageSize = null,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return $this->withPageSize($query, $remaining);
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        $url = $response->json($this->nextUrlAt);

        return is_string($url) && $url !== '' ? new NextPage(url: $url) : null;
    }
}
