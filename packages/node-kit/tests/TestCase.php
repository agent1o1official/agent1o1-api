<?php

namespace Agent1o1\NodeKit\Tests;

use Agent1o1\NodeKit\NodeKitServiceProvider;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with the Node Kit service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [NodeKitServiceProvider::class];
    }
}
