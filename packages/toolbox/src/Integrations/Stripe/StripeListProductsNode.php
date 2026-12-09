<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Products', 'Lists products, newest first.', ActionEffect::Read)]
class StripeListProductsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'active' => Field::select('Status', ['' => 'Any', 'true' => 'Active', 'false' => 'Archived']),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/products', 'products', [
            'active' => filled($config['active'] ?? null) ? filter_var($config['active'], FILTER_VALIDATE_BOOLEAN) : null,
        ]);
    }
}
