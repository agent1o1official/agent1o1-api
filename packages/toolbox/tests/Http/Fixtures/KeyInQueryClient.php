<?php

namespace Agent1o1\Toolbox\Tests\Http\Fixtures;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * An API that takes its key as a query parameter.
 */
class KeyInQueryClient extends ApiClient
{
    public function name(): string
    {
        return 'Keyed';
    }

    protected function baseUrl(): string
    {
        return 'https://keyed.test/';
    }

    protected function authentication(): Authentication
    {
        return Authentication::query('key', $this->credentials->token);
    }
}
