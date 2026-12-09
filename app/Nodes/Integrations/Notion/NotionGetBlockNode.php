<?php

namespace App\Nodes\Integrations\Notion;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Block', 'Gets one block of a page.', ActionEffect::Read)]
class NotionGetBlockNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'block' => Field::required(Field::text('Block', 'The id (or link) of the block.')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeBlock($this->get($run, '/blocks/'.$this->id($config, 'block', 'The block'), $config));
    }
}
