<?php

namespace Agent1o1\NodeKit;

use Agent1o1\NodeKit\Console\CacheNodesCommand;
use Agent1o1\NodeKit\Console\CheckNodesCommand;
use Agent1o1\NodeKit\Console\ClearNodesCommand;
use Agent1o1\NodeKit\Console\ListNodesCommand;
use Agent1o1\NodeKit\Console\LockNodesCommand;
use Agent1o1\NodeKit\Discovery\NodeDiscoverer;
use Agent1o1\NodeKit\Discovery\NodeManifest;
use Agent1o1\NodeKit\Lock\NodeLock;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

class NodeKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/node-kit.php', 'node-kit');

        $this->app->singleton(NodeManifest::class, fn ($app): NodeManifest => new NodeManifest(
            new NodeDiscoverer(
                $app['config']->get('node-kit.paths', []),
                $app['config']->get('node-kit.implementations', []),
            ),
            $app->make(Filesystem::class),
            $app['config']->get('node-kit.cache_path'),
        ));

        $this->app->singleton(NodeLock::class, fn ($app): NodeLock => new NodeLock(
            $app->make(Filesystem::class),
            $app['config']->get('node-kit.lock_path'),
        ));
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([__DIR__.'/../config/node-kit.php' => config_path('node-kit.php')], 'node-kit-config');

        $this->commands([
            CacheNodesCommand::class,
            ClearNodesCommand::class,
            ListNodesCommand::class,
            LockNodesCommand::class,
            CheckNodesCommand::class,
        ]);

        $this->optimizes(optimize: 'nodes:cache', clear: 'nodes:clear', key: 'nodes');
    }
}
