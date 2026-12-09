<?php

namespace App\Integrations\GoogleAnalytics;

use App\Integrations\Google\GoogleClient;

/**
 * The Google Analytics API.
 */
class GoogleAnalyticsClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Analytics';
    }

    protected function baseUrl(): string
    {
        return 'https://analyticsdata.googleapis.com/v1beta';
    }
}
