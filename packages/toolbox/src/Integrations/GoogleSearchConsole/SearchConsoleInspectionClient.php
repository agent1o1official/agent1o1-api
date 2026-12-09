<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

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
