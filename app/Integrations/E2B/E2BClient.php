<?php

namespace App\Integrations\E2B;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * E2B's control plane, which creates sandboxes and keeps them alive, with
 * the platform's API key in `X-API-Key`. Its host is configured.
 */
class E2BClient extends ApiClient
{
    public function name(): string
    {
        return 'E2B';
    }

    protected function baseUrl(): string
    {
        return (string) config('assistant.sandbox.api_url');
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-API-Key', $this->credentials->token);
    }
}
