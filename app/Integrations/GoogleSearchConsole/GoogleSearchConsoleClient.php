<?php

namespace App\Integrations\GoogleSearchConsole;

use App\Integrations\Google\GoogleClient;

/**
 * The Google Search Console API.
 */
class GoogleSearchConsoleClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Search Console';
    }

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/webmasters/v3';
    }
}
