<?php

namespace App\Integrations\ZohoBooks;

use App\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Books, which also reports a failure with HTTP 200 and a `code` that
 * is not 0.
 */
class ZohoBooksClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Books';
    }

    protected function isFailure(Response $response): bool
    {
        return ! $response->successful() || (int) ($response->json('code') ?? 0) !== 0;
    }

    protected function codeOf(Response $response): mixed
    {
        return $response->json('code');
    }
}
