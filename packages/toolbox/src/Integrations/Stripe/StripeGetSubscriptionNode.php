<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Subscription', 'Reads one subscription.', ActionEffect::Read)]
class StripeGetSubscriptionNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'subscription_id' => Field::required(Field::dynamic('Subscription', 'stripe.subscriptions', null, 'sub_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/subscriptions/'.$this->stripeId($config, 'subscription_id', 'sub', 'subscription id'));
    }
}
