<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Mail, whose error is an `errorCode` or a status description.
 */
class ZohoMailClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Mail';
    }

    protected function messageOf(Response $response): mixed
    {
        return $response->json('data.errorCode') ?? $response->json('status.description') ?? $response->json('data.moreInfo');
    }
}
