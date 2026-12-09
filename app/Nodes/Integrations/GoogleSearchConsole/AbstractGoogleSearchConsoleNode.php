<?php

namespace App\Nodes\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleSearchConsole\GoogleSearchConsoleClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared request handling for the Google Search Console node family.
 */
#[Integration(key: 'google_search_console', name: 'Google Search Console')]
abstract class AbstractGoogleSearchConsoleNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The GoogleSearchConsole client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleSearchConsoleClient(RunContext $run, array $config): GoogleSearchConsoleClient
    {
        return GoogleSearchConsoleClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * @return array<string, mixed>
     */
    protected function siteField(): array
    {
        return Field::dynamic('Site', 'google_search_console.sites', 'Pick a site. A domain property looks like sc-domain:example.com.', 'https://example.com/');
    }

    /**
     * `/sites/{siteUrl}` with the URL encoded: it contains `:` and `/`.
     *
     * @param  array<string, mixed>  $config
     */
    protected function sitePath(array $config): string
    {
        return '/sites/'.rawurlencode((string) $config['site_url']);
    }
}
