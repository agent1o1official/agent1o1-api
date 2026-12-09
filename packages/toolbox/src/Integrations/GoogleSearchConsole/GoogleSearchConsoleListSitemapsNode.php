<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Sitemaps', 'Lists a site\'s sitemaps, when they were last read and whether they have errors.', ActionEffect::Read)]
class GoogleSearchConsoleListSitemapsNode extends AbstractGoogleSearchConsoleNode
{
    protected function configFields(): array
    {
        return [
            'site_url' => Field::required($this->siteField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleSearchConsoleClient($run, $config)->get($this->sitePath($config).'/sitemaps');

        return ['sitemaps' => array_map(fn (array $sitemap): array => [
            'path' => $sitemap['path'] ?? null,
            'last_submitted' => $sitemap['lastSubmitted'] ?? null,
            'last_downloaded' => $sitemap['lastDownloaded'] ?? null,
            'is_pending' => (bool) ($sitemap['isPending'] ?? false),
            'errors' => (int) ($sitemap['errors'] ?? 0),
            'warnings' => (int) ($sitemap['warnings'] ?? 0),
        ], (array) ($response['sitemap'] ?? []))];
    }
}
