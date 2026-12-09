<?php

namespace App\Integrations\GoogleAnalytics;

use App\Integrations\Google\GoogleClient;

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
