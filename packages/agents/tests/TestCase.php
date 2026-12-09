<?php

namespace Agent1o1\Agents\Tests;

use Agent1o1\Agents\AgentsServiceProvider;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with the agents service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [AgentsServiceProvider::class];
    }
}
