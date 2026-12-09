<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Order Transactions', 'Lists the payments, refunds and authorizations of an order.', ActionEffect::Read)]
class ShopifyListOrderTransactionsNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'order_id' => Field::required(Field::text('Order ID', 'The number in the order\'s admin link, not the #1001 name.', '450789469')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $transactions = (array) ($this->shopify($run, $config, 'GET', "/orders/{$this->shopifyId($config, 'order_id', 'order id')}/transactions.json")['transactions'] ?? []);

        return ['transactions' => $transactions, 'count' => count($transactions)];
    }
}
