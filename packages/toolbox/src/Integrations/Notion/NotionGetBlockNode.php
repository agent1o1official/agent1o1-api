<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Block', 'Gets one block of a page.', ActionEffect::Read)]
class NotionGetBlockNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'block' => Field::required(Field::text('Block', 'The id (or link) of the block.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeBlock($this->get($run, '/blocks/'.$this->id($config, 'block', 'The block'), $config));
    }
}
