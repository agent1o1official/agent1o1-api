<?php

namespace Agent1o1\Inference\Access;

/**
 * One model route as the access layer needs it: plain values, cacheable.
 */
final readonly class RouteData
{
    public function __construct(
        public string $id,
        public string $catalogId,
        public string $provider,
        public string $modelId,
        public int $priority,
        public bool $enabled,
        public ?string $memberLabel,
        public bool $memberSelectable,
    ) {}
}
