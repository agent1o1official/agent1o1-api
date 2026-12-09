<?php

namespace App\Nodes\Integrations\GoogleSearchConsole;

use Agent1o1\NodeKit\Attributes\Integration;
use Agent1o1\NodeKit\Schema\Field;
use App\Contracts\ChecksConnectorCredential;
use App\Contracts\DeclaresEffect;
use App\Contracts\NodeContract;
use App\Nodes\Concerns\DescribedByAttributes;
use App\Nodes\Integrations\Concerns\CallsGoogleJsonApi;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;

/**
 * Shared request handling for the Google Search Console node family.
 */
#[Integration(key: 'google_search_console', name: 'Google Search Console')]
abstract class AbstractGoogleSearchConsoleNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use CallsGoogleJsonApi;
    use ChecksGoogleCredential;
    use DescribedByAttributes;

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/webmasters/v3';
    }

    protected function appName(): string
    {
        return 'Google Search Console';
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
