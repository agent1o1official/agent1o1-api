<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Payment Intents', 'Lists payments, newest first.', ActionEffect::Read)]
class StripeListPaymentIntentsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::dynamic('Customer', 'stripe.customers', 'Only this customer\'s payments.', 'cus_...'),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/payment_intents', 'payment_intents', [
            'customer' => $this->optionalId($config, 'customer_id', 'cus', 'customer id'),
            'created' => $this->createdRange($config),
        ]);
    }
}
