<?php

namespace Agent1o1\Inference\Tests;

use Agent1o1\Inference\InferenceServiceProvider;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with the inference service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [InferenceServiceProvider::class];
    }
}
