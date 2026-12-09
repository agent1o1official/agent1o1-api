<?php

namespace App\Integrations\Tavily;

use App\Integrations\ApiKeyServiceClient;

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
