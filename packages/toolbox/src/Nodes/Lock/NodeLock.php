<?php

namespace Agent1o1\Toolbox\Nodes\Lock;

use Illuminate\Filesystem\Filesystem;
use JsonException;

/**
 * The lock file: every released node type, the class that serves it, its
 * name and a hash of its description.
 *
 * A type in the lock is a promise to saved workflows. It can't disappear and
 * its description can't change without someone rewriting the lock on purpose,
 * which shows up in review.
 */
final readonly class NodeLock
{
    public function __construct(
        private Filesystem $files,
        private string $path,
    ) {}

    public function exists(): bool
    {
        return $this->files->exists($this->path);
    }

    /**
     * @return array<string, array{source: string, name: string, hash: string}>
     *
     * @throws JsonException
     */
    public function read(): array
    {
        if (! $this->exists()) {
            return [];
        }

        return json_decode($this->files->get($this->path), true, flags: JSON_THROW_ON_ERROR)['nodes'] ?? [];
    }

    /**
     * @param  array<string, array{source: string, name: string, description: array<string, mixed>}>  $described
     * @return array<string, array{source: string, name: string, hash: string}>
     */
    public function entriesFor(array $described): array
    {
        ksort($described);

        return array_map(fn (array $node): array => [
            'source' => $node['source'],
            'name' => $node['name'],
            'hash' => self::hash($node['description']),
        ], $described);
    }

    /**
     * @param  array<string, array{source: string, name: string, hash: string}>  $entries
     */
    public function write(array $entries): void
    {
        ksort($entries);

        $this->files->put(
            $this->path,
            json_encode(['nodes' => $entries], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL,
        );
    }

    /**
     * @param  array<string, array{source: string, name: string, hash: string}>  $locked
     * @param  array<string, array{source: string, name: string, hash: string}>  $current
     */
    public function diff(array $locked, array $current): NodeLockDiff
    {
        $both = array_intersect_key($current, $locked);

        return new NodeLockDiff(
            missing: array_map('strval', array_keys(array_diff_key($locked, $current))),
            added: array_map('strval', array_keys(array_diff_key($current, $locked))),
            changed: array_map('strval', array_keys(array_filter($both, fn (array $entry, string $type): bool => $entry['hash'] !== $locked[$type]['hash'] || $entry['name'] !== $locked[$type]['name'], ARRAY_FILTER_USE_BOTH))),
            moved: array_map('strval', array_keys(array_filter($both, fn (array $entry, string $type): bool => $entry['source'] !== $locked[$type]['source'], ARRAY_FILTER_USE_BOTH))),
        );
    }

    /**
     * @param  array<string, mixed>  $description
     */
    public static function hash(array $description): string
    {
        return hash('sha256', json_encode($description, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
    }
}
