<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Invoices', 'Lists invoices, newest first.', ActionEffect::Read)]
class StripeListInvoicesNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::dynamic('Customer', 'stripe.customers', null, 'cus_...'),
            'subscription_id' => Field::advanced(Field::dynamic('Subscription', 'stripe.subscriptions', null, 'sub_...')),
            'status' => Field::select('Status', ['' => 'Any', 'draft' => 'Draft', 'open' => 'Open', 'paid' => 'Paid', 'uncollectible' => 'Uncollectible', 'void' => 'Void']),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/invoices', 'invoices', [
            'customer' => $this->optionalId($config, 'customer_id', 'cus', 'customer id'),
            'subscription' => $this->optionalId($config, 'subscription_id', 'sub', 'subscription id'),
            'status' => filled($config['status'] ?? null) ? (string) $config['status'] : null,
            'created' => $this->createdRange($config),
        ]);
    }
}
