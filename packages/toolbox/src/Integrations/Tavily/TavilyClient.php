<?php

namespace Agent1o1\Toolbox\Integrations\Tavily;

use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Tavily, with a bearer API key.
 */
class TavilyClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Tavily';
    }

    protected function baseUrl(): string
    {
        return 'https://api.tavily.com';
    }
}
