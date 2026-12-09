<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Customers', 'Lists customers, newest first, optionally only the ones with an email address.', ActionEffect::Read)]
class StripeListCustomersNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::text('Email', 'Only customers with exactly this email address.', 'ada@example.com'),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/customers', 'customers', [
            'email' => filled($config['email'] ?? null) ? trim((string) $config['email']) : null,
            'created' => $this->createdRange($config),
        ]);
    }
}
