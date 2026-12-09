<?php

namespace Agent1o1\Toolbox;

use Composer\InstalledVersions;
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

        AboutCommand::add('Agent1o1', fn (): array => [
            'Toolbox' => InstalledVersions::getPrettyVersion('agent1o1/toolbox'),
        ]);
    }
}
