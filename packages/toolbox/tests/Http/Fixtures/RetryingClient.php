<?php

namespace Agent1o1\Toolbox\Tests\Http\Fixtures;

use Agent1o1\Toolbox\Http\Retries\RetryPolicy;

/**
 * The example API with a retry policy a test chooses.
 */
class RetryingClient extends ExampleClient
{
    public static ?RetryPolicy $policy = null;

    protected function retryPolicy(): RetryPolicy
    {
        return self::$policy ?? parent::retryPolicy();
    }
}
