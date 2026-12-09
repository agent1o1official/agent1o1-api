<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Dispute', 'Reads one dispute, with its reason, status and the date the evidence is due.', ActionEffect::Read)]
class StripeGetDisputeNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'dispute_id' => Field::required(Field::text('Dispute ID', null, 'dp_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'GET', '/disputes/'.$this->stripeId($config, 'dispute_id', 'dp', 'dispute id'));
    }
}
