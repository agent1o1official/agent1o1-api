<?php

namespace Agent1o1\Toolbox\Integrations\GoogleAnalytics;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Analytics Admin API, which lists the accounts and properties.
 */
class GoogleAnalyticsAdminClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Analytics';
    }

    protected function baseUrl(): string
    {
        return 'https://analyticsadmin.googleapis.com/v1beta';
    }
}
