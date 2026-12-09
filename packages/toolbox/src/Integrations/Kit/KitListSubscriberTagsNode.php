<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Subscriber Tags', 'Lists the tags a subscriber has.', ActionEffect::Read)]
class KitListSubscriberTagsNode extends AbstractKitNode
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
        $tags = $this->listAll($run, $config, "/subscribers/{$id}/tags", 'tags', [], 1000);

        return ['tags' => array_map(fn (array $tag): array => ['id' => $tag['id'] ?? null, 'name' => $tag['name'] ?? null, 'tagged_at' => $tag['created_at'] ?? null], $tags), 'count' => count($tags)];
    }
}
