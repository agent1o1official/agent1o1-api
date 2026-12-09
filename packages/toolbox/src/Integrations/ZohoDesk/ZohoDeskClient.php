<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Desk, which names the organization (stored as `org_id`) in an
 * `orgId` header on every request.
 */
class ZohoDeskClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Desk';
    }

    protected function authentication(): Authentication
    {
        return Authentication::headers(['Authorization' => 'Zoho-oauthtoken '.$this->credentials->token, 'orgId' => $this->credentials->value('org_id')]);
    }

    protected function codeOf(Response $response): mixed
    {
        return $response->json('errorCode');
    }
}
