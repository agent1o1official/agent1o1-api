<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSearchConsole;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Sites', 'Lists the sites the account can see, and its permission level on each.', ActionEffect::Read)]
class GoogleSearchConsoleListSitesNode extends AbstractGoogleSearchConsoleNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleSearchConsoleClient($run, $config)->get('/sites');

        return ['sites' => array_map(fn (array $site): array => [
            'site_url' => $site['siteUrl'] ?? null,
            'permission_level' => $site['permissionLevel'] ?? null,
        ], (array) ($response['siteEntry'] ?? []))];
    }
}
