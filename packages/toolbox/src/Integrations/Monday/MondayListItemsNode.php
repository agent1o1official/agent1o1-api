<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Items', 'Lists the items of a board, newest first, optionally only one group\'s. Each item\'s column values are keyed by column title and by id.', ActionEffect::Read)]
class MondayListItemsNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'group_id' => Field::advanced($this->groupField('Only group')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $group = filled($config['group_id'] ?? null) ? $this->shortId($config, 'group_id', 'The group') : null;
        $items = $this->readItems($run, $config, $this->numericId($config, 'board_id', 'The board'), $group, '__creation_log__', $this->limit($config, 50));

        return ['items' => array_map($this->shapeItem(...), $items), 'count' => count($items)];
    }
}
