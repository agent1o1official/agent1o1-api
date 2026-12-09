<?php

namespace Agent1o1\Toolbox;

use Agent1o1\Toolbox\Nodes\Console\CacheNodesCommand;
use Agent1o1\Toolbox\Nodes\Console\CheckNodesCommand;
use Agent1o1\Toolbox\Nodes\Console\ClearNodesCommand;
use Agent1o1\Toolbox\Nodes\Console\ListNodesCommand;
use Agent1o1\Toolbox\Nodes\Console\LockNodesCommand;
use Agent1o1\Toolbox\Nodes\Discovery\NodeDiscoverer;
use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use Agent1o1\Toolbox\Nodes\Lock\NodeLock;
use Agent1o1\Toolbox\Nodes\NodeRegistry;
use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use Composer\InstalledVersions;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;

class ToolboxServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/toolbox.php', 'toolbox');

        $this->discoverNodesIn('Agent1o1\\Toolbox\\Integrations', __DIR__.'/Integrations');
        $this->discoverNodesIn('Agent1o1\\Toolbox\\DataTransform', __DIR__.'/DataTransform');

        $this->app->singleton(NodeManifest::class, fn ($app): NodeManifest => new NodeManifest(
            new NodeDiscoverer(
                $app['config']->get('toolbox.nodes.paths', []),
                $app['config']->get('toolbox.nodes.implementations', []),
            ),
            $app->make(Filesystem::class),
            $app['config']->get('toolbox.nodes.cache_path'),
        ));

        $this->app->singleton(NodeLock::class, fn ($app): NodeLock => new NodeLock(
            $app->make(Filesystem::class),
            $app['config']->get('toolbox.nodes.lock_path'),
        ));

        $this->app->singleton(NodeRegistry::class, function ($app): NodeRegistry {
            $registry = new NodeRegistry;

            foreach ($app->make(NodeManifest::class)->classes() as $type => $class) {
                $registry->register($type, $class);
            }

            return $registry;
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([__DIR__.'/../config/toolbox.php' => config_path('toolbox.php')], 'toolbox-config');

        $this->commands([
            CacheNodesCommand::class,
            ClearNodesCommand::class,
            ListNodesCommand::class,
            LockNodesCommand::class,
            CheckNodesCommand::class,
        ]);

        $this->optimizes(optimize: 'nodes:cache', clear: 'nodes:clear', key: 'nodes');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Toolbox' => InstalledVersions::getPrettyVersion('agent1o1/toolbox'),
        ]);
    }

    /**
     * Adds one of this package's folders to node discovery, next to the
     * folders the app lists in `toolbox.nodes.paths`, and looks there for
     * dropdown sources too. Keyed by namespace, so running twice (as with a
     * cached config) changes nothing.
     */
    private function discoverNodesIn(string $namespace, string $path): void
    {
        $config = $this->app->make(Repository::class);

        $config->set('toolbox.nodes.paths', [...$config->get('toolbox.nodes.paths', []), $namespace => $path]);

        $implementations = $config->get('toolbox.nodes.implementations', []);
        $implementations[OptionsSource::class] = [...$implementations[OptionsSource::class] ?? [], $namespace => $path];
        $config->set('toolbox.nodes.implementations', $implementations);
    }
}
