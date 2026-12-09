<?php

namespace Agent1o1\Toolbox\Integrations\Calendly;

use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Calendly, with a bearer token.
 */
class CalendlyClient extends ApiKeyServiceClient
{
    /**
     * Also the start of every resource URI Calendly gives out.
     */
    public const string API_URL = 'https://api.calendly.com';

    public function name(): string
    {
        return 'Calendly';
    }

    protected function baseUrl(): string
    {
        return self::API_URL;
    }
}
