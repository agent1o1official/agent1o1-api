<?php

namespace Agent1o1\NodeKit\Discovery;

use Agent1o1\NodeKit\Metadata\NodeMetadata;
use Illuminate\Support\Str;
use LogicException;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

/**
 * Finds every class marked #[Node] under the configured folders, without
 * building any of them.
 */
final readonly class NodeDiscoverer
{
    /**
     * @param  array<string, string>  $paths  namespace => folder
     */
    public function __construct(private array $paths) {}

    /**
     * Metadata for every discovered node, keyed and sorted by type.
     *
     * @return array<string, NodeMetadata>
     *
     * @throws LogicException when two classes claim the same type
     */
    public function discover(): array
    {
        $nodes = [];

        foreach ($this->paths as $namespace => $path) {
            if (! is_dir($path)) {
                continue;
            }

            foreach (Finder::create()->files()->in($path)->name('*.php')->sortByName() as $file) {
                $class = $this->classFor($namespace, $path, $file);

                if (! class_exists($class) || ! NodeMetadata::describes($class)) {
                    continue;
                }

                $metadata = NodeMetadata::for($class);

                if (isset($nodes[$metadata->type])) {
                    throw new LogicException("Node type [{$metadata->type}] is claimed by both [{$nodes[$metadata->type]->class}] and [{$class}].");
                }

                $nodes[$metadata->type] = $metadata;
            }
        }

        ksort($nodes);

        return $nodes;
    }

    /**
     * @return class-string
     */
    private function classFor(string $namespace, string $path, SplFileInfo $file): string
    {
        $relative = Str::after($file->getRealPath(), realpath($path).DIRECTORY_SEPARATOR);

        /** @var class-string */
        return trim($namespace, '\\').'\\'.str_replace([DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $relative);
    }
}
