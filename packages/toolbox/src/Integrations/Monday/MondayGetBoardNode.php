<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Board', 'Reads a board with its groups and columns (the ids to use when writing values).', ActionEffect::Read)]
class MondayGetBoardNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->monday($run, $config, 'query ($ids: [ID!]) { boards(ids: $ids) { id name description board_kind state groups { id title color } columns { id title type } } }', ['ids' => [$this->numericId($config, 'board_id', 'The board')]]);
        $board = (array) (($found['boards'] ?? [])[0] ?? throw new RuntimeException('monday.com error: that board was not found, or the token cannot see it.'));

        return [
            'id' => isset($board['id']) ? (string) $board['id'] : null,
            'name' => $board['name'] ?? null,
            'description' => $board['description'] ?? null,
            'kind' => $board['board_kind'] ?? null,
            'groups' => array_values(array_map(fn (array $group): array => ['id' => $group['id'] ?? null, 'title' => $group['title'] ?? null], array_filter((array) ($board['groups'] ?? []), 'is_array'))),
            'columns' => array_values(array_map(fn (array $column): array => ['id' => $column['id'] ?? null, 'title' => $column['title'] ?? null, 'type' => $column['type'] ?? null], array_filter((array) ($board['columns'] ?? []), 'is_array'))),
        ];
    }
}
