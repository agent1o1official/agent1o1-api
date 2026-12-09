<?php

namespace Agent1o1\Toolbox\Integrations\Hunter;

use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Hunter.io: the API key in `X-API-KEY`.
 */
class HunterClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Hunter';
    }

    protected function baseUrl(): string
    {
        return 'https://api.hunter.io/v2';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-API-KEY', $this->credentials->token);
    }
}
