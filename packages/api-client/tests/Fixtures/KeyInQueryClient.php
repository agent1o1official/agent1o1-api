<?php

namespace Agent1o1\ApiClient\Tests\Fixtures;

use Agent1o1\ApiClient\ApiClient;
use Agent1o1\ApiClient\Authentication;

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
