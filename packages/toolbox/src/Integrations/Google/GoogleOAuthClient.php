<?php

namespace Agent1o1\Toolbox\Integrations\Google;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * Google's OAuth endpoints, which read the token from the query.
 */
class GoogleOAuthClient extends ApiClient
{
    public function name(): string
    {
        return 'Google';
    }

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/oauth2/v3';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }
}
