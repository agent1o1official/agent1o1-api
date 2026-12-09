<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Subscriptions', 'Lists subscriptions, newest first. Cancelled ones are left out unless you ask for them.', ActionEffect::Read)]
class StripeListSubscriptionsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::dynamic('Customer', 'stripe.customers', null, 'cus_...'),
            'price_id' => Field::advanced(Field::dynamic('Price', 'stripe.prices', null, 'price_...')),
            'status' => Field::select('Status', ['' => 'Not cancelled', 'all' => 'All', 'active' => 'Active', 'trialing' => 'Trialing', 'past_due' => 'Past due', 'unpaid' => 'Unpaid', 'canceled' => 'Cancelled', 'incomplete' => 'Incomplete', 'paused' => 'Paused']),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/subscriptions', 'subscriptions', [
            'customer' => $this->optionalId($config, 'customer_id', 'cus', 'customer id'),
            'price' => $this->optionalId($config, 'price_id', 'price', 'price id'),
            'status' => filled($config['status'] ?? null) ? (string) $config['status'] : null,
            'created' => $this->createdRange($config),
        ]);
    }
}
