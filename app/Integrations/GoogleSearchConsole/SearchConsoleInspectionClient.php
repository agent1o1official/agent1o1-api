<?php

namespace App\Integrations\GoogleSearchConsole;

use App\Integrations\Google\GoogleClient;

/**
 * The Search Console API on its newer host, which inspects URLs.
 */
class SearchConsoleInspectionClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Search Console';
    }

    protected function baseUrl(): string
    {
        return 'https://searchconsole.googleapis.com/v1';
    }
}
