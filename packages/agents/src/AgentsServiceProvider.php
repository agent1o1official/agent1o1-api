<?php

namespace Agent1o1\Agents;

use Agent1o1\Agents\Console\InstallCommand;
use Agent1o1\Agents\Listeners\ScheduleSessionEvaluation;
use Agent1o1\Toolbox\Nodes\DiscoversNodes;
use Agent1o1\Toolbox\Runs\RunCompleted;
use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AgentsServiceProvider extends ServiceProvider
{
    use DiscoversNodes;

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/agents.php', 'agents');

        $this->discoverNodesIn('Agent1o1\\Agents\\AiAutomation', __DIR__.'/AiAutomation');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Event::listen(RunCompleted::class, ScheduleSessionEvaluation::class);

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([InstallCommand::class]);

        $this->publishes([__DIR__.'/../config/agents.php' => config_path('agents.php')], 'agents-config');

        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'agents-migrations');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Agents' => InstalledVersions::getPrettyVersion('agent1o1/agents'),
        ]);
    }
}
