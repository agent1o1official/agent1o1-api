<?php

namespace App\Integrations\E2B;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * One E2B sandbox, called at its own host by full URL, with the sandbox's
 * access token in `X-Access-Token` when it has one. Code runs come back as
 * NDJSON and files as they are, so no Accept header is sent.
 */
class E2BSandboxClient extends ApiClient
{
    public function name(): string
    {
        return 'E2B sandbox';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        return $this->credentials->token === ''
            ? Authentication::none()
            : Authentication::header('X-Access-Token', $this->credentials->token);
    }

    protected function acceptsJson(): bool
    {
        return false;
    }
}
