<?php

namespace Agent1o1\Toolbox\Nodes\Concerns;

use InvalidArgumentException;

/**
 * Reading values out of a node's config, the same way in every node.
 */
trait ReadsNodeConfig
{
    /**
     * A trimmed value that must be filled in.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function requiredString(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        return $value !== '' ? $value : throw new InvalidArgumentException("{$label} is required.");
    }

    /**
     * How many items to return: the config's `limit`, kept between 1 and
     * `$max` (or `maxLimit()`).
     *
     * @param  array<string, mixed>  $config
     */
    protected function limit(array $config, int $default = 25, ?int $max = null): int
    {
        return max(1, min($max ?? $this->maxLimit(), (int) ($config['limit'] ?? $default)));
    }

    /**
     * The most items a node of this integration returns.
     */
    protected function maxLimit(): int
    {
        return 1000;
    }
}
