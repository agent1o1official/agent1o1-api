<?php

namespace Agent1o1\Inference;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\FailureMessage;
use Agent1o1\Inference\Access\SeatContextRepository;
use Agent1o1\Inference\Console\InstallCommand;
use Agent1o1\Inference\Observability\AiCallContext;
use Agent1o1\Inference\Support\RetriesProviderConnections;
use Agent1o1\Toolbox\Nodes\DiscoversNodes;
use Agent1o1\Toolbox\Runs\DescribesFailures;
use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class InferenceServiceProvider extends ServiceProvider
{
    use DiscoversNodes;

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/inference.php', 'inference');

        $this->discoverNodesIn('Agent1o1\\Inference\\AiAutomation', __DIR__.'/AiAutomation');

        $this->app->bind(DescribesFailures::class, FailureMessage::class);
        $this->app->singleton(OperatorEndpoints::class);
        $this->app->scoped(AiCallContext::class);
        $this->app->scoped(AiProviderSettings::class);
        $this->app->scoped(CatalogIndexRepository::class);
        $this->app->scoped(SeatContextRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // A dropped connection to an AI provider is retried a couple of times
        // before the call fails: see `RetriesProviderConnections`.
        Http::globalMiddleware(RetriesProviderConnections::middleware());

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([InstallCommand::class]);

        $this->publishes([__DIR__.'/../config/inference.php' => config_path('inference.php')], 'inference-config');

        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'inference-migrations');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Inference' => InstalledVersions::getPrettyVersion('agent1o1/inference'),
        ]);
    }
}
