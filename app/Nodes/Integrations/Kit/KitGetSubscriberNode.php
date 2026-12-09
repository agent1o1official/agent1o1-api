<?php

namespace App\Nodes\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Subscriber', 'Gets a subscriber by email or id, with their state and custom fields.', ActionEffect::Read)]
class KitGetSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->subscriberId($run, $config);

        return $this->shapeSubscriber((array) data_get((array) $this->kit($run, $config, 'GET', "/subscribers/{$id}"), 'subscriber', []));
    }
}
