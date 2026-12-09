<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Dispute', 'Adds evidence to a dispute, and sends it to the bank when you say so. Once sent it can\'t be changed.', ActionEffect::External)]
class StripeUpdateDisputeNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'dispute_id' => Field::required(Field::text('Dispute ID', null, 'dp_...')),
            'evidence' => Field::json('Evidence', 'Stripe\'s evidence fields as JSON, such as {"customer_name": "Ada", "product_description": "Pro plan", "uncategorized_text": "..."}.'),
            'submit' => Field::boolean('Send to the bank now', 'Submits the evidence. It can\'t be changed afterwards.'),
            'metadata' => Field::advanced(Field::keyValue('Metadata', 'Your own notes on the record, such as an order id.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $evidence = $this->decoded($config['evidence'] ?? null, 'The evidence') ?? [];
        $evidence = collect($evidence)->reject(fn (mixed $value): bool => is_array($value) || $value === null)->map(fn (mixed $value): string => (string) $value)->all();

        return $this->stripe($run, $config, 'POST', '/disputes/'.$this->stripeId($config, 'dispute_id', 'dp', 'dispute id'), [
            'evidence' => $evidence !== [] ? $evidence : null,
            'submit' => filter_var($config['submit'] ?? false, FILTER_VALIDATE_BOOLEAN) ?: null,
            'metadata' => $this->metadata($config),
        ]);
    }
}
