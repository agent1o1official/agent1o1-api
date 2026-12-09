<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unsubscribe Subscriber', 'Unsubscribes a subscriber from all your emails.', ActionEffect::Write)]
class KitUnsubscribeSubscriberNode extends AbstractKitNode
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

        $this->kit($run, $config, 'POST', "/subscribers/{$id}/unsubscribe");

        return ['unsubscribed' => true, 'subscriber_id' => $id];
    }
}
