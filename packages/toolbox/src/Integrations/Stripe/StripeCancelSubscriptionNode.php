<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Subscription', 'Cancels a subscription now, or when the period the customer paid for ends.', ActionEffect::Destructive)]
class StripeCancelSubscriptionNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'subscription_id' => Field::required(Field::dynamic('Subscription', 'stripe.subscriptions', null, 'sub_...')),
            'when' => Field::select('When', ['period_end' => 'At the end of the period', 'now' => 'Right now'], null, 'period_end'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $subscription = $this->stripeId($config, 'subscription_id', 'sub', 'subscription id');

        if ((string) ($config['when'] ?? 'period_end') === 'now') {
            return $this->stripe($run, $config, 'DELETE', "/subscriptions/{$subscription}");
        }

        return $this->stripe($run, $config, 'POST', "/subscriptions/{$subscription}", ['cancel_at_period_end' => true]);
    }
}
