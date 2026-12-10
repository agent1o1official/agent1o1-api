<?php

namespace Agent1o1\Workflows;

use Agent1o1\Toolbox\Nodes\DiscoversNodes;
use Agent1o1\Toolbox\Runs\RunCompleted;
use Agent1o1\Toolbox\Runs\RunFailed;
use Agent1o1\Workflows\Console\InstallCommand;
use Agent1o1\Workflows\Listeners\ResumeParentOnChildRunCompleted;
use Agent1o1\Workflows\Listeners\ResumeParentOnChildRunFailed;
use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class WorkflowsServiceProvider extends ServiceProvider
{
    use DiscoversNodes;

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/workflows.php', 'workflows');

        $this->discoverNodesIn('Agent1o1\\Workflows\\FlowLogic', __DIR__.'/FlowLogic');
        $this->discoverNodesIn('Agent1o1\\Workflows\\TriggersEvents', __DIR__.'/TriggersEvents');
        $this->discoverNodesIn('Agent1o1\\Workflows\\InputsOutputs', __DIR__.'/InputsOutputs');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // A child run settling resumes the step that started it.
        Event::listen(RunCompleted::class, ResumeParentOnChildRunCompleted::class);
        Event::listen(RunFailed::class, ResumeParentOnChildRunFailed::class);

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([InstallCommand::class]);

        $this->publishes([__DIR__.'/../config/workflows.php' => config_path('workflows.php')], 'workflows-config');

        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'workflows-migrations');

        AboutCommand::add('Agent1o1', fn (): array => [
            'Workflows' => InstalledVersions::getPrettyVersion('agent1o1/workflows'),
        ]);
    }
}
