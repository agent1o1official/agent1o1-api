<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Refund', 'Refunds a payment, in full or in part. Name the payment intent or the charge.', ActionEffect::External)]
class StripeCreateRefundNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'payment_intent_id' => Field::text('Payment intent ID', 'The payment to refund. Use this or a charge.', 'pi_...'),
            'charge_id' => Field::text('Charge ID', null, 'ch_...'),
            'amount' => Field::integer('Amount', 'In the smallest unit of the currency. Empty refunds everything that is left.', null, 1),
            'reason' => Field::select('Reason', ['duplicate' => 'Duplicate', 'fraudulent' => 'Fraudulent', 'requested_by_customer' => 'Requested by customer']),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
            'idempotency_key' => $this->idempotencyField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $intent = $this->optionalId($config, 'payment_intent_id', 'pi', 'payment intent id');
        $charge = $this->optionalId($config, 'charge_id', 'ch', 'charge id');

        if (($intent === null) === ($charge === null)) {
            throw new InvalidArgumentException('Name either the payment intent or the charge to refund.');
        }

        return $this->stripe($run, $config, 'POST', '/refunds', [
            'payment_intent' => $intent,
            'charge' => $charge,
            'amount' => filled($config['amount'] ?? null) ? $this->amount($config, 'amount', 'The amount') : null,
            'reason' => filled($config['reason'] ?? null) ? (string) $config['reason'] : null,
            'metadata' => $this->metadata($config),
        ], $this->idempotencyKey($config));
    }
}
