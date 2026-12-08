<?php

namespace Agent1o1\NodeKit\Discovery;

use Agent1o1\NodeKit\Metadata\NodeMetadata;
use Illuminate\Filesystem\Filesystem;

/**
 * The discovered nodes, read from the cache file when there is one and found
 * by scanning otherwise. Scanned at most once per process.
 */
final class NodeManifest
{
    /**
     * @var array<string, NodeMetadata>|null
     */
    private ?array $nodes = null;

    public function __construct(
        private readonly NodeDiscoverer $discoverer,
        private readonly Filesystem $files,
        private readonly string $cachePath,
    ) {}

    /**
     * Every node class, keyed and sorted by type.
     *
     * @return array<string, class-string>
     */
    public function classes(): array
    {
        return array_map(fn (NodeMetadata $metadata): string => $metadata->class, $this->nodes());
    }

    /**
     * @return array<string, NodeMetadata>
     */
    public function nodes(): array
    {
        return $this->nodes ??= $this->isCached() ? $this->readCache() : $this->discoverer->discover();
    }

    public function isCached(): bool
    {
        return $this->files->exists($this->cachePath);
    }

    /**
     * Scans the folders and writes the cache file.
     *
     * @return array<string, NodeMetadata>
     */
    public function cache(): array
    {
        $this->clear();
        $nodes = $this->discoverer->discover();

        $this->files->ensureDirectoryExists(dirname($this->cachePath));
        $this->files->put(
            $this->cachePath,
            '<?php return '.var_export(array_map(fn (NodeMetadata $metadata): array => $metadata->toArray(), $nodes), true).';'.PHP_EOL,
        );

        return $this->nodes = $nodes;
    }

    /**
     * Removes the cache file.
     */
    public function clear(): void
    {
        if ($this->files->exists($this->cachePath)) {
            $this->files->delete($this->cachePath);
        }

        $this->nodes = null;
        NodeMetadata::flush();
    }

    /**
     * @return array<string, NodeMetadata>
     */
    private function readCache(): array
    {
        return array_map(function (array $data): NodeMetadata {
            $metadata = NodeMetadata::fromArray($data);
            NodeMetadata::remember($metadata);

            return $metadata;
        }, require $this->cachePath);
    }
}
