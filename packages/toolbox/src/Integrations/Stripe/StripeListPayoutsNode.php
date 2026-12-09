<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Payouts', 'Lists payouts to the bank account, newest first.', ActionEffect::Read)]
class StripeListPayoutsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['' => 'Any', 'pending' => 'Pending', 'in_transit' => 'In transit', 'paid' => 'Paid', 'failed' => 'Failed', 'canceled' => 'Cancelled']),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/payouts', 'payouts', [
            'status' => filled($config['status'] ?? null) ? (string) $config['status'] : null,
            'created' => $this->createdRange($config),
        ]);
    }
}
