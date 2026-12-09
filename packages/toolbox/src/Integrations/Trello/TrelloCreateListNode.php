<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create List', 'Adds a list (column) to a board.', ActionEffect::Write)]
class TrelloCreateListNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'name' => Field::required(Field::text('Name', null, 'In review')),
            'position' => Field::advanced(Field::text('Position', 'top, bottom, or a number. Empty is the bottom.', 'top')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->trello($run, $config, 'POST', '/lists', ['name' => $this->requiredString($config, 'name', 'The name'), 'idBoard' => $this->id($config, 'board_id', 'The board'), 'pos' => $this->position($config)]);

        return ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'board_id' => $list['idBoard'] ?? null];
    }
}
