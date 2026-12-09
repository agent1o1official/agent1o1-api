<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Subscriber', 'Gets a subscriber by email or id, with their state and custom fields.', ActionEffect::Read)]
class KitGetSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->subscriberId($run, $config);

        return $this->shapeSubscriber((array) data_get((array) $this->kit($run, $config, 'GET', "/subscribers/{$id}"), 'subscriber', []));
    }
}
