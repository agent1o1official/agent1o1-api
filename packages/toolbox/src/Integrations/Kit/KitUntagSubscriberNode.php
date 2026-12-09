<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Tag from Subscriber', 'Takes a tag off a subscriber.', ActionEffect::Write)]
class KitUntagSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'tag_id' => Field::required($this->tagField()),
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = $this->numericId($config, 'tag_id', 'The tag');
        $id = $this->subscriberId($run, $config);

        $this->kit($run, $config, 'DELETE', "/tags/{$tag}/subscribers/{$id}");

        return ['untagged' => true, 'tag_id' => $tag, 'subscriber_id' => $id];
    }
}
