<?php

namespace App\Integrations\BraveSearch;

use Agent1o1\Toolbox\Http\Authentication;
use App\Integrations\ApiKeyServiceClient;

/**
 * Brave Search: the subscription token in `X-Subscription-Token`.
 */
class BraveSearchClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Brave Search';
    }

    protected function baseUrl(): string
    {
        return 'https://api.search.brave.com/res/v1';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-Subscription-Token', $this->credentials->token);
    }
}
