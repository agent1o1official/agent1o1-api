<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Payment Intent', 'Cancels a payment that has not been paid yet.', ActionEffect::Write)]
class StripeCancelPaymentIntentNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payment_intent_id' => Field::required(Field::text('Payment intent ID', null, 'pi_...')),
            'reason' => Field::select('Reason', ['duplicate' => 'Duplicate', 'fraudulent' => 'Fraudulent', 'requested_by_customer' => 'Requested by customer', 'abandoned' => 'Abandoned']),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $reason = (string) ($config['reason'] ?? '');

        return $this->stripe($run, $config, 'POST', '/payment_intents/'.$this->stripeId($config, 'payment_intent_id', 'pi', 'payment intent id').'/cancel', [
            'cancellation_reason' => $reason !== '' ? $reason : null,
        ]);
    }
}
