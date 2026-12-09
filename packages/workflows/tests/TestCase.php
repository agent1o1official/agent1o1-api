<?php

namespace Agent1o1\Workflows\Tests;

use Agent1o1\Workflows\WorkflowsServiceProvider;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with the workflows service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [WorkflowsServiceProvider::class];
    }
}
