<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Charges', 'Lists charges, newest first.', ActionEffect::Read)]
class StripeListChargesNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::dynamic('Customer', 'stripe.customers', 'Only this customer\'s charges.', 'cus_...'),
            'payment_intent_id' => Field::advanced(Field::text('Payment intent ID', null, 'pi_...')),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/charges', 'charges', [
            'customer' => $this->optionalId($config, 'customer_id', 'cus', 'customer id'),
            'payment_intent' => $this->optionalId($config, 'payment_intent_id', 'pi', 'payment intent id'),
            'created' => $this->createdRange($config),
        ]);
    }
}
