<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Integrations\Zoho\ZohoClient;
use Illuminate\Http\Client\Response;

/**
 * Zoho Projects, under the connection's portal (stored as `portal_id`).
 */
class ZohoProjectsClient extends ZohoClient
{
    public function name(): string
    {
        return 'Zoho Projects';
    }

    protected function baseUrl(): string
    {
        return parent::baseUrl().'/portal/'.$this->credentials->value('portal_id');
    }

    protected function messageOf(Response $response): mixed
    {
        return $response->json('message') ?? $response->json('error.message');
    }
}
