<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Checkout Session', 'Reads a Checkout session, with its payment status.', ActionEffect::Read)]
class StripeGetCheckoutSessionNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'session_id' => Field::required(Field::text('Session ID', null, 'cs_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/checkout/sessions/'.$this->stripeId($config, 'session_id', 'cs', 'checkout session id'));
    }
}
