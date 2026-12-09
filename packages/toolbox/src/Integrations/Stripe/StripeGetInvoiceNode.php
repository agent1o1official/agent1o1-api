<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Invoice', 'Reads one invoice.', ActionEffect::Read)]
class StripeGetInvoiceNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'invoice_id' => Field::required(Field::text('Invoice ID', null, 'in_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/invoices/'.$this->stripeId($config, 'invoice_id', 'in', 'invoice id'));
    }
}
