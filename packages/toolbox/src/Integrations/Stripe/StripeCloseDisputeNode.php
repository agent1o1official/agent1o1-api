<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Close Dispute', 'Accepts a dispute and gives up the money. This can\'t be undone.', ActionEffect::Destructive)]
class StripeCloseDisputeNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'dispute_id' => Field::required(Field::text('Dispute ID', null, 'dp_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/disputes/'.$this->stripeId($config, 'dispute_id', 'dp', 'dispute id').'/close');
    }
}
