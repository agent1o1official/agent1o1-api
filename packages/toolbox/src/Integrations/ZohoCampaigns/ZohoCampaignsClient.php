<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Campaigns, which takes form posts and also reports a failure with
 * HTTP 200 and `status: error`.
 */
class ZohoCampaignsClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Campaigns';
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }

    protected function encodeBody(array $body): array|object
    {
        return $body;
    }

    protected function isFailure(Response $response): bool
    {
        return ! $response->successful() || $response->json('status') === 'error';
    }

    protected function codeOf(Response $response): mixed
    {
        return $response->json('code');
    }
}
