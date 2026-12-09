<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Cancel Order', 'Cancels an order, optionally putting the items back in stock and telling the customer. This can\'t be undone.', ActionEffect::Destructive)]
class ShopifyCancelOrderNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
            'reason' => Field::select('Reason', ['customer' => 'Customer changed their mind', 'inventory' => 'Out of stock', 'fraud' => 'Fraud', 'declined' => 'Payment declined', 'other' => 'Other'], null, 'other'),
            'restock' => Field::boolean('Put the items back in stock'),
            'notify_customer' => Field::boolean('Email the customer'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $reason = (string) ($config['reason'] ?? 'other');

        if (! in_array($reason, ['customer', 'inventory', 'fraud', 'declined', 'other'], true)) {
            throw new InvalidArgumentException('Pick one of the reasons Shopify knows.');
        }

        $id = $this->shopifyId($config, 'order_id', 'order id');

        return (array) ($this->shopify($run, $config, 'POST', "/orders/{$id}/cancel.json", [
            'reason' => $reason,
            'restock' => filter_var($config['restock'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'email' => filter_var($config['notify_customer'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]) ?: []);
    }
}
