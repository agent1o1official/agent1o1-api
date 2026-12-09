<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Payment Intent', 'Reads one payment, with its status.', ActionEffect::Read)]
class StripeGetPaymentIntentNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payment_intent_id' => Field::required(Field::text('Payment intent ID', null, 'pi_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/payment_intents/'.$this->stripeId($config, 'payment_intent_id', 'pi', 'payment intent id'));
    }
}
