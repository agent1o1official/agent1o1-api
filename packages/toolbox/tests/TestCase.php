<?php

namespace Agent1o1\Toolbox\Tests;

use Agent1o1\Toolbox\ToolboxServiceProvider;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with the toolbox service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [ToolboxServiceProvider::class];
    }
}
