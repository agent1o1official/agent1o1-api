<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Refunds', 'Lists refunds, newest first.', ActionEffect::Read)]
class StripeListRefundsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payment_intent_id' => Field::text('Payment intent ID', null, 'pi_...'),
            'charge_id' => Field::advanced(Field::text('Charge ID', null, 'ch_...')),
            'since' => Field::advanced(Field::datetime('Created after', 'Only records created at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only records created at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/refunds', 'refunds', [
            'payment_intent' => $this->optionalId($config, 'payment_intent_id', 'pi', 'payment intent id'),
            'charge' => $this->optionalId($config, 'charge_id', 'ch', 'charge id'),
            'created' => $this->createdRange($config),
        ]);
    }
}
