<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Board', 'Reads a board with its lists.', ActionEffect::Read)]
class TrelloGetBoardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'board_id', 'The board');
        $board = $this->trello($run, $config, 'GET', "/boards/{$id}", ['fields' => 'id,name,desc,url,closed', 'lists' => 'open', 'list_fields' => 'id,name']);

        return ['id' => $board['id'] ?? $id, 'name' => $board['name'] ?? null, 'description' => $board['desc'] ?? null, 'url' => $board['url'] ?? null, 'closed' => (bool) ($board['closed'] ?? false), 'lists' => array_values(array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null], array_filter((array) ($board['lists'] ?? []), 'is_array')))];
    }
}
