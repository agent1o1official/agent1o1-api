<?php

namespace Agent1o1\Toolbox\Nodes\Discovery;

use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use Illuminate\Filesystem\Filesystem;
use LogicException;

/**
 * The discovered nodes, integrations and interface implementations, read
 * from the cache file when there is one and found by scanning otherwise.
 * Scanned at most once per process.
 */
final class NodeManifest
{
    private ?Discovery $discovery = null;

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
        return $this->discovery()->nodes;
    }

    /**
     * Every class carrying #[Integration], keyed and sorted by integration key.
     *
     * @return array<string, class-string>
     */
    public function integrations(): array
    {
        return $this->discovery()->integrations;
    }

    /**
     * The class carrying #[Integration] for a key, if any.
     *
     * @return class-string|null
     */
    public function integration(string $key): ?string
    {
        return $this->integrations()[$key] ?? null;
    }

    /**
     * The concrete classes implementing an interface listed under
     * `toolbox.nodes.implementations`, sorted by name.
     *
     * @template T of object
     *
     * @param  class-string<T>  $interface
     * @return list<class-string<T>>
     *
     * @throws LogicException when the interface isn't configured for discovery
     */
    public function implementations(string $interface): array
    {
        /** @var list<class-string<T>> */
        return $this->discovery()->implementations[$interface]
            ?? throw new LogicException("[{$interface}] is not listed in toolbox.nodes.implementations, so its classes aren't discovered.");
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
        $discovery = $this->discoverer->scan();

        $this->files->ensureDirectoryExists(dirname($this->cachePath));
        $this->files->put($this->cachePath, '<?php return '.var_export($discovery->toArray(), true).';'.PHP_EOL);

        return ($this->discovery = $discovery)->nodes;
    }

    /**
     * Removes the cache file.
     */
    public function clear(): void
    {
        if ($this->files->exists($this->cachePath)) {
            $this->files->delete($this->cachePath);
        }

        $this->discovery = null;
        NodeMetadata::flush();
    }

    private function discovery(): Discovery
    {
        return $this->discovery ??= $this->isCached()
            ? Discovery::fromArray(require $this->cachePath)
            : $this->discoverer->scan();
    }
}
