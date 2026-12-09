<?php

namespace Agent1o1\Workflows;

use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;

class WorkflowsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/workflows.php', 'workflows');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([__DIR__.'/../config/workflows.php' => config_path('workflows.php')], 'workflows-config');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Workflows' => InstalledVersions::getPrettyVersion('agent1o1/workflows'),
        ]);
    }
}
