<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Prices', 'Lists prices, newest first.', ActionEffect::Read)]
class StripeListPricesNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'product_id' => Field::dynamic('Product', 'stripe.products', null, 'prod_...'),
            'active' => Field::select('Status', ['' => 'Any', 'true' => 'Active', 'false' => 'Archived']),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/prices', 'prices', [
            'product' => $this->optionalId($config, 'product_id', 'prod', 'product id'),
            'active' => filled($config['active'] ?? null) ? filter_var($config['active'], FILTER_VALIDATE_BOOLEAN) : null,
        ]);
    }
}
