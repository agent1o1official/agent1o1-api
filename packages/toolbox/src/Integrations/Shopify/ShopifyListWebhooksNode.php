<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Webhooks', 'Lists the webhooks this app has set up on the store.', ActionEffect::Read)]
class ShopifyListWebhooksNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $webhooks = array_values(array_filter((array) ($this->shopify($run, $config, 'GET', '/webhooks.json')['webhooks'] ?? []), 'is_array'));

        return ['webhooks' => $webhooks, 'count' => count($webhooks)];
    }
}
