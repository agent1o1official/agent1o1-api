<?php

namespace Agent1o1\Toolbox\Http\Pagination;

use Illuminate\Http\Client\Response;

/**
 * The response names the next page with an opaque cursor, which is sent
 * back as a query parameter (`next_cursor`, Google's `nextPageToken`,
 * Asana's `next_page.offset`).
 */
final readonly class CursorPagination implements Pagination
{
    use ReadsItems;

    public function __construct(
        private string $cursorParam,
        private string $nextCursorAt,
        private ?string $itemsAt = 'data',
        private ?string $limitParam = null,
        private ?int $pageSize = null,
    ) {}

    public function firstPage(array $query, int $remaining): array
    {
        return [...$this->withPageSize($query, $remaining), $this->cursorParam => null];
    }

    public function nextPage(Response $response, array $query, int $remaining): ?NextPage
    {
        $cursor = $response->json($this->nextCursorAt);

        if (! is_scalar($cursor) || (string) $cursor === '') {
            return null;
        }

        return new NextPage([...$this->withPageSize($query, $remaining), $this->cursorParam => (string) $cursor]);
    }
}
