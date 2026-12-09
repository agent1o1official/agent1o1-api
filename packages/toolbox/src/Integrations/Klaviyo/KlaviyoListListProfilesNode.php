<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Profiles on a List', 'Lists the profiles on a list or in a segment.', ActionEffect::Read)]
class KlaviyoListListProfilesNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resourceId($config, 'list_id', 'The list');
        [$profiles] = $this->listAll($run, $config, "/lists/{$id}/profiles/", [], $this->limit($config, 50, 10000), 100);

        return ['profiles' => array_map($this->shapeProfile(...), $profiles), 'count' => count($profiles), 'list_id' => $id];
    }
}
