<?php

namespace Agent1o1\Toolbox\Http\Pagination;

/**
 * The request for the next page: new query values for the same path, or a
 * full URL the API handed back.
 */
final readonly class NextPage
{
    /**
     * @param  array<string, mixed>  $query
     */
    public function __construct(
        public array $query = [],
        public ?string $url = null,
    ) {}
}
