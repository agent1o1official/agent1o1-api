<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Boards', 'Lists the boards, most recently used first.', ActionEffect::Read)]
class MondayListBoardsNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $boards = array_values(array_filter((array) ($this->monday($run, $config, 'query ($limit: Int) { boards(limit: $limit, state: active, order_by: used_at) { id name description board_kind workspace { id name } } }', ['limit' => $this->limit($config, 50, 500)])['boards'] ?? []), 'is_array'));

        return ['boards' => array_map(fn (array $board): array => ['id' => isset($board['id']) ? (string) $board['id'] : null, 'name' => $board['name'] ?? null, 'description' => $board['description'] ?? null, 'kind' => $board['board_kind'] ?? null, 'workspace' => data_get($board, 'workspace.name')], $boards), 'count' => count($boards)];
    }
}
