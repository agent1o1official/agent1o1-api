<?php

namespace App\Nodes\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleSearchConsole\SearchConsoleInspectionClient;

#[Node('Inspect URL', 'Tells whether Google has indexed a page, and when it was last crawled.', ActionEffect::Read)]
class GoogleSearchConsoleInspectUrlNode extends AbstractGoogleSearchConsoleNode
{
    protected function configFields(): array
    {
        return [
            'site_url' => Field::required($this->siteField()),
            'inspection_url' => Field::required(Field::text('Page URL', 'A full URL on the site above.', 'https://example.com/blog/post')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = SearchConsoleInspectionClient::for($this->resolveApiCredentials($run, $config))->post('/urlInspection/index:inspect', [
            'inspectionUrl' => $config['inspection_url'],
            'siteUrl' => $config['site_url'],
        ]);

        $index = (array) ($response['inspectionResult']['indexStatusResult'] ?? []);

        return [
            'verdict' => $index['verdict'] ?? null,
            'coverage' => $index['coverageState'] ?? null,
            'indexing_state' => $index['indexingState'] ?? null,
            'robots_txt_state' => $index['robotsTxtState'] ?? null,
            'last_crawl_time' => $index['lastCrawlTime'] ?? null,
            'google_canonical' => $index['googleCanonical'] ?? null,
            'user_canonical' => $index['userCanonical'] ?? null,
            'crawled_as' => $index['crawledAs'] ?? null,
            'report_url' => $response['inspectionResult']['inspectionResultLink'] ?? null,
        ];
    }
}
