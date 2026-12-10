<?php

namespace Agent1o1\Inference\Tests;

use Agent1o1\Inference\InferenceServiceProvider;
use Illuminate\Support\ServiceProvider;
use Laravel\Ai\AiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a minimal Laravel application with Laravel AI and the inference
 * service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [AiServiceProvider::class, InferenceServiceProvider::class];
    }
}
