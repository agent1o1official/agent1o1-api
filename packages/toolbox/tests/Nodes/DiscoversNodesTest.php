<?php

use Agent1o1\Toolbox\Nodes\DiscoversNodes;
use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use Agent1o1\Toolbox\Tests\TestCase;
use Agent1o1\Toolbox\ToolboxServiceProvider;
use Illuminate\Support\ServiceProvider;

uses(TestCase::class);

it('keeps the toolbox settings when a package adds its folder before the toolbox registers', function () {
    // As if the toolbox had not registered yet, with no published config.
    config()->set('toolbox', []);

    $package = new class($this->app) extends ServiceProvider
    {
        use DiscoversNodes;

        public function register(): void
        {
            $this->discoverNodesIn('Acme\\Nodes', '/acme/Nodes');
        }
    };

    $package->register();
    (new ToolboxServiceProvider($this->app))->register();

    expect(config('toolbox.nodes.paths'))->toHaveKeys(['App\\Nodes', 'Acme\\Nodes', 'Agent1o1\\Toolbox\\Integrations'])
        ->and(config('toolbox.nodes.implementations')[OptionsSource::class])->toHaveKey('Acme\\Nodes')
        ->and(config('toolbox.nodes.lock_path'))->toBe(base_path('nodes.lock'))
        ->and(config('toolbox.nodes.cache_path'))->toBe(base_path('bootstrap/cache/nodes.php'));
});
