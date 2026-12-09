<?php

namespace Agent1o1\Toolbox\Integrations\CalCom;

use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Cal.com v2, with a bearer API key. Each endpoint family asks for its own
 * `cal-api-version` header, which the nodes send.
 */
class CalComClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Cal.com';
    }

    protected function baseUrl(): string
    {
        return 'https://api.cal.com/v2';
    }
}
