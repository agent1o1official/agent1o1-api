<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Customer', 'Creates a customer.', ActionEffect::Write)]
class StripeCreateCustomerNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::text('Email', null, 'ada@example.com'),
            'name' => Field::text('Name', null, 'Ada Lovelace'),
            'phone' => Field::advanced(Field::text('Phone')),
            'description' => Field::advanced(Field::text('Description')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/customers', [
            ...$this->filled($config, ['email', 'name', 'phone', 'description']),
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }
}
