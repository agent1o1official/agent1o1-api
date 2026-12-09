<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Payout', 'Pays out part of the available balance to the bank account.', ActionEffect::External)]
class StripeCreatePayoutNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'amount' => Field::required(Field::integer('Amount', 'In the smallest unit of the currency.', null, 1)),
            'currency' => Field::required(Field::text('Currency', null, 'usd')),
            'method' => Field::select('Speed', ['standard' => 'Standard', 'instant' => 'Instant (fee)'], null, 'standard'),
            'description' => Field::advanced(Field::text('Description')),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $method = (string) ($config['method'] ?? 'standard');

        if (! in_array($method, ['standard', 'instant'], true)) {
            throw new InvalidArgumentException('The speed is standard or instant.');
        }

        return $this->stripe($run, $config, 'POST', '/payouts', [
            'amount' => $this->amount($config, 'amount', 'The amount'),
            'currency' => $this->currency($config),
            'method' => $method,
            ...$this->filled($config, ['description']),
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }
}
