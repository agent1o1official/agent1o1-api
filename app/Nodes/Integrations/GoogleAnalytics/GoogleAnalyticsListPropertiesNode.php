<?php

namespace App\Nodes\Integrations\GoogleAnalytics;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleAnalytics\GoogleAnalyticsAdminClient;

#[Node('List Properties', 'Lists the GA4 properties the account can see.', ActionEffect::Read)]
class GoogleAnalyticsListPropertiesNode extends AbstractGoogleAnalyticsNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = GoogleAnalyticsAdminClient::for($this->resolveApiCredentials($run, $config))->get('/accountSummaries', ['pageSize' => 200]);
        $properties = [];

        foreach ((array) ($response['accountSummaries'] ?? []) as $account) {
            foreach ((array) ($account['propertySummaries'] ?? []) as $property) {
                $properties[] = [
                    'property_id' => preg_replace('#^properties/#', '', (string) ($property['property'] ?? '')),
                    'name' => $property['displayName'] ?? null,
                    'account' => $account['displayName'] ?? null,
                ];
            }
        }

        return ['properties' => $properties];
    }
}
