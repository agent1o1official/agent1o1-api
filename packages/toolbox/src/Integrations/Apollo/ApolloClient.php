<?php

namespace Agent1o1\Toolbox\Integrations\Apollo;

use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Apollo.io: the API key in `x-api-key`, with caching turned off.
 */
class ApolloClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Apollo';
    }

    protected function baseUrl(): string
    {
        return 'https://api.apollo.io/api/v1';
    }

    protected function authentication(): Authentication
    {
        return Authentication::headers(['x-api-key' => $this->credentials->token, 'Cache-Control' => 'no-cache']);
    }
}
