<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Flow Status', 'Turns a flow live, back to draft, or to manual (people are only added by hand).', ActionEffect::External)]
class KlaviyoSetFlowStatusNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'flow_id' => Field::required(Field::dynamic('Flow', 'klaviyo.flows', 'Pick a flow.', 'Welcome series')),
            'status' => Field::required(Field::select('Status', ['live' => 'Live', 'draft' => 'Draft', 'manual' => 'Manual'], null, 'live')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resourceId($config, 'flow_id', 'The flow');
        $status = (string) ($config['status'] ?? 'live');

        if (! in_array($status, ['live', 'draft', 'manual'], true)) {
            throw new InvalidArgumentException("\"{$status}\" is not a flow status. Use live, draft or manual.");
        }

        $this->klaviyo($run, $config, 'PATCH', "/flows/{$id}/", ['data' => ['type' => 'flow', 'id' => $id, 'attributes' => ['status' => $status]]]);

        return ['flow_id' => $id, 'status' => $status];
    }
}
