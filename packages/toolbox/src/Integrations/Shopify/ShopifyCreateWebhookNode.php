<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Webhook', 'Sets up a webhook that posts a topic such as orders/create to an https address.', ActionEffect::Write)]
class ShopifyCreateWebhookNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'topic' => Field::required(Field::text('Topic', 'Such as orders/create or customers/update.', 'orders/create')),
            'address' => Field::required(Field::text('Address', 'Must be https.', 'https://example.com/shopify')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $topic = $this->requiredString($config, 'topic', 'The topic');
        $address = $this->requiredString($config, 'address', 'The address');

        if (preg_match('~^[a-z_]+/[a-z_]+$~', $topic) !== 1) {
            throw new InvalidArgumentException('A topic looks like orders/create.');
        }

        if (! str_starts_with($address, 'https://')) {
            throw new InvalidArgumentException('The address must start with https://.');
        }

        return (array) ($this->shopify($run, $config, 'POST', '/webhooks.json', ['webhook' => ['topic' => $topic, 'address' => $address, 'format' => 'json']])['webhook'] ?? []);
    }
}
