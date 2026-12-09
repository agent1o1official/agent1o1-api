<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\Response;

/**
 * Zoho CRM (v7), under the account's API domain (stored as `base`). A body
 * is sent as it is.
 */
class ZohoCrmClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho';
    }

    protected function baseUrl(): string
    {
        return parent::baseUrl().'/crm/v7';
    }

    protected function codeOf(Response $response): mixed
    {
        return $response->json('code');
    }

    protected function errorFormat(): ErrorFormat
    {
        return parent::errorFormat()
            ->hint(401, 'Reconnect Zoho: the token was refused.')
            ->hint(403, 'The Zoho user is not allowed to do that, or the refresh token lacks the scope.');
    }

    protected function encodeBody(array $body): array|object
    {
        return $body;
    }
}
