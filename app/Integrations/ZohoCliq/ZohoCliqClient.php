<?php

namespace App\Integrations\ZohoCliq;

use App\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Cliq, whose error is a `message`, or else only a `code`.
 */
class ZohoCliqClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Cliq';
    }

    protected function messageOf(Response $response): mixed
    {
        return $response->json('message') ?? $response->json('code');
    }
}
