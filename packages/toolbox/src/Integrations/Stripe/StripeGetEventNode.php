<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Event', 'Reads one event (Stripe keeps them for 30 days), with the object it is about.', ActionEffect::Read)]
class StripeGetEventNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'event_id' => Field::required(Field::text('Event ID', null, 'evt_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeEvent($this->stripe($run, $config, 'GET', '/events/'.$this->stripeId($config, 'event_id', 'evt', 'event id')));
    }
}
