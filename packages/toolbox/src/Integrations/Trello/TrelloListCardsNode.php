<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Cards', 'Lists the cards in a list, or on a whole board.', ActionEffect::Read)]
class TrelloListCardsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => $this->boardField(),
            'list_id' => $this->listField(),
            'status' => Field::advanced(Field::select('Show', ['open' => 'Open cards', 'closed' => 'Archived cards', 'all' => 'All'], null, 'open')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = in_array($config['status'] ?? 'open', ['open', 'closed', 'all'], true) ? ($config['status'] ?? 'open') : 'open';
        $path = filled($config['list_id'] ?? null) ? '/lists/'.$this->id($config, 'list_id', 'The list').'/cards' : '/boards/'.$this->id($config, 'board_id', 'The board or the list').'/cards';
        $cards = array_slice(array_values(array_filter($this->trello($run, $config, 'GET', $path, ['filter' => $status, 'fields' => 'id,name,desc,shortUrl,idList,idBoard,due,dueComplete,closed,idLabels,idMembers,dateLastActivity', 'limit' => $this->limit($config, 50)]), 'is_array')), 0, $this->limit($config, 50));

        return ['cards' => array_map($this->shapeCard(...), $cards), 'count' => count($cards)];
    }
}
