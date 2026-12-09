<?php

namespace Agent1o1\Toolbox\Nodes\Discovery;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use Illuminate\Support\Str;
use LogicException;
use ReflectionClass;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

/**
 * Finds every class marked #[Node] or #[Integration] under the node folders,
 * and every concrete class implementing a configured interface under its
 * own folders, without building any of them.
 */
final readonly class NodeDiscoverer
{
    /**
     * @param  array<string, string>  $paths  namespace => folder holding nodes
     * @param  array<class-string, array<string, string>>  $implementations  interface => [namespace => folder]
     */
    public function __construct(
        private array $paths,
        private array $implementations = [],
    ) {}

    /**
     * @throws LogicException when two classes claim the same node type or integration key
     */
    public function scan(): Discovery
    {
        $nodes = [];
        $integrations = [];

        foreach ($this->classesIn($this->paths) as $class) {
            if (NodeMetadata::describes($class)) {
                $metadata = NodeMetadata::for($class);

                if (isset($nodes[$metadata->type])) {
                    throw new LogicException("Node type [{$metadata->type}] is claimed by both [{$nodes[$metadata->type]->class}] and [{$class}].");
                }

                $nodes[$metadata->type] = $metadata;
            }

            $integration = (new ReflectionClass($class))->getAttributes(Integration::class)[0] ?? null;

            if ($integration !== null) {
                $key = $integration->newInstance()->key;

                if (isset($integrations[$key])) {
                    throw new LogicException("Integration [{$key}] is declared by both [{$integrations[$key]}] and [{$class}].");
                }

                $integrations[$key] = $class;
            }
        }

        ksort($nodes);
        ksort($integrations);

        return new Discovery($nodes, $integrations, $this->findImplementations());
    }

    /**
     * Metadata for every discovered node, keyed and sorted by type.
     *
     * @return array<string, NodeMetadata>
     *
     * @throws LogicException when two classes claim the same type
     */
    public function discover(): array
    {
        return $this->scan()->nodes;
    }

    /**
     * @return array<class-string, list<class-string>>
     */
    private function findImplementations(): array
    {
        $found = [];

        foreach ($this->implementations as $interface => $paths) {
            $found[$interface] = array_values(array_filter(
                $this->classesIn($paths),
                fn (string $class): bool => is_subclass_of($class, $interface) && (new ReflectionClass($class))->isInstantiable(),
            ));
        }

        return $found;
    }

    /**
     * Every class or interface defined under the folders, sorted by name.
     *
     * @param  array<string, string>  $paths  namespace => folder
     * @return list<class-string>
     */
    private function classesIn(array $paths): array
    {
        $classes = [];

        foreach ($paths as $namespace => $path) {
            if (! is_dir($path)) {
                continue;
            }

            foreach (Finder::create()->files()->in($path)->name('*.php') as $file) {
                $class = $this->classFor($namespace, $path, $file);

                if (class_exists($class)) {
                    $classes[] = $class;
                }
            }
        }

        sort($classes);

        return $classes;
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
