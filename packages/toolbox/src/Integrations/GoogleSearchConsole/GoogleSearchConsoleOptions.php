<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Nodes\Options\HttpOptionsSource;
use Agent1o1\Toolbox\Nodes\Options\NodeOption;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;

/**
 * The sites the member has in Search Console. The value is the site URL
 * (`https://example.com/` or `sc-domain:example.com`) the reports take.
 */
class GoogleSearchConsoleOptions extends HttpOptionsSource
{
    public function sources(): array
    {
        return ['google_search_console.sites'];
    }

    protected function appName(): string
    {
        return 'Google Search Console';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        $body = $this->callClient(GoogleSearchConsoleClient::withToken((string) $query->token), '/sites');

        $options = collect($body['siteEntry'] ?? [])
            ->filter(fn (mixed $site): bool => is_array($site) && isset($site['siteUrl']) && $query->matches((string) $site['siteUrl']))
            ->map(fn (array $site): NodeOption => new NodeOption(
                (string) $site['siteUrl'],
                null,
                isset($site['permissionLevel']) ? str_replace('site', '', (string) $site['permissionLevel']) : null,
            ));

        return new NodeOptionsPage($options);
    }
}
