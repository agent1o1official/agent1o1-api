<?php

namespace Agent1o1\Inference;

use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;

class InferenceServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/inference.php', 'inference');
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

        $this->publishes([__DIR__.'/../config/inference.php' => config_path('inference.php')], 'inference-config');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Inference' => InstalledVersions::getPrettyVersion('agent1o1/inference'),
        ]);
    }
}
