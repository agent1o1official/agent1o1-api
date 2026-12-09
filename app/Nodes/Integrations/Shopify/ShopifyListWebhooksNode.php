<?php

namespace App\Nodes\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Webhooks', 'Lists the webhooks this app has set up on the store.', ActionEffect::Read)]
class ShopifyListWebhooksNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $webhooks = array_values(array_filter((array) ($this->shopify($run, $config, 'GET', '/webhooks.json')['webhooks'] ?? []), 'is_array'));

        return ['webhooks' => $webhooks, 'count' => count($webhooks)];
    }
}
