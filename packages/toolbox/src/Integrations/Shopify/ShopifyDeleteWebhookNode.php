<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Webhook', 'Removes a webhook.', ActionEffect::Destructive)]
class ShopifyDeleteWebhookNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'webhook_id' => Field::required(Field::text('Webhook ID', null, '4759306')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'webhook_id', 'webhook id');
        $this->shopify($run, $config, 'DELETE', "/webhooks/{$id}.json");

        return ['deleted' => true, 'webhook_id' => $id];
    }
}
