<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Block', 'Deletes a block (moves it to the trash).', ActionEffect::Destructive)]
class NotionDeleteBlockNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'block' => Field::required(Field::text('Block', 'The id (or link) of the block.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $blockId = $this->id($config, 'block', 'The block');
        $this->delete($run, "/blocks/{$blockId}", $config);

        return ['id' => $blockId, 'deleted' => true];
    }
}
