<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * The next page is the `rel="next"` URL in the `Link` header (GitHub,
 * Shopify).
 */
final readonly class LinkHeaderPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private ?string $itemsAt = null,
        private ?string $limitParam = 'per_page',
        private ?int $pageSize = 100,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return $this->withPageSize($query, $remaining);
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        foreach (explode(',', $response->header('Link')) as $link) {
            if (preg_match('/<([^>]+)>\s*;\s*rel="?next"?/i', $link, $match) === 1) {
                return new NextPage(url: $match[1]);
            }
        }

        return null;
    }
}
