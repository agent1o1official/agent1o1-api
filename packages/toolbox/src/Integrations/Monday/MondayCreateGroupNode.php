<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Group', 'Adds a group (a section of items) to a board.', ActionEffect::Write)]
class MondayCreateGroupNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'name' => Field::required(Field::text('Name', null, 'This week')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $group = (array) ($this->monday($run, $config, 'mutation ($board: ID!, $name: String!) { create_group(board_id: $board, group_name: $name) { id title } }', ['board' => $this->numericId($config, 'board_id', 'The board'), 'name' => $this->requiredString($config, 'name', 'The name')])['create_group'] ?? []);

        return ['id' => $group['id'] ?? null, 'title' => $group['title'] ?? null];
    }
}
