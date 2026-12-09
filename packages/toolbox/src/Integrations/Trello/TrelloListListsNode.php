<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists on a Board', 'Lists the lists (columns) of a board in order.', ActionEffect::Read)]
class TrelloListListsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'include_archived' => Field::advanced(Field::boolean('Include archived lists', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->trello($run, $config, 'GET', '/boards/'.$this->id($config, 'board_id', 'The board').'/lists', ['filter' => ($config['include_archived'] ?? false) ? 'all' : 'open', 'fields' => 'id,name,closed,pos']);

        return ['lists' => array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'archived' => (bool) ($list['closed'] ?? false), 'position' => $list['pos'] ?? null], array_values(array_filter($lists, 'is_array'))), 'count' => count($lists)];
    }
}
