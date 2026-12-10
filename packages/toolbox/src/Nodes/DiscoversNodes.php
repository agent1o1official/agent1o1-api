<?php

namespace Agent1o1\Toolbox\Nodes;

use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use Illuminate\Contracts\Config\Repository;

/**
 * For a package's service provider: adds one of the package's folders to node
 * discovery, next to the folders the app lists in `toolbox.nodes.paths`, and
 * looks there for dropdown sources too.
 */
trait DiscoversNodes
{
    /**
     * Keyed by namespace, so running twice (as with a cached config) changes
     * nothing. The toolbox's own settings are merged in first, so a package
     * that registers before the toolbox does not lose them.
     */
    protected function discoverNodesIn(string $namespace, string $path): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/toolbox.php', 'toolbox');

        $config = $this->app->make(Repository::class);

        $config->set('toolbox.nodes.paths', [...$config->get('toolbox.nodes.paths', []), $namespace => $path]);

        $implementations = $config->get('toolbox.nodes.implementations', []);
        $implementations[OptionsSource::class] = [...$implementations[OptionsSource::class] ?? [], $namespace => $path];
        $config->set('toolbox.nodes.implementations', $implementations);
    }
}
