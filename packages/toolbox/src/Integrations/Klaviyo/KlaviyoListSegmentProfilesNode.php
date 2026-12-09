<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Segment Profiles', 'Lists the profiles currently in a segment.', ActionEffect::Read)]
class KlaviyoListSegmentProfilesNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'segment_id' => Field::required(Field::dynamic('Segment', 'klaviyo.segments', 'Pick a segment.', 'Big spenders')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resourceId($config, 'segment_id', 'The segment');
        [$profiles] = $this->listAll($run, $config, "/segments/{$id}/profiles/", [], $this->limit($config, 50, 10000), 100);

        return ['profiles' => array_map($this->shapeProfile(...), $profiles), 'count' => count($profiles), 'segment_id' => $id];
    }
}
