<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Cards', 'Finds cards by words in their title, description or comments, optionally on certain boards.', ActionEffect::Read)]
class TrelloSearchCardsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Search', 'Words to find. Trello also takes operators like @ada, #label, list:"Done" and is:open.', 'launch')),
            'board_ids' => Field::advanced(Field::dynamic('Only on boards', 'trello.boards', null, 'Marketing', multiple: true, type: 'array')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $boards = $this->ids($config['board_ids'] ?? [], 'A board');
        $found = $this->trello($run, $config, 'GET', '/search', [
            'query' => $this->requiredString($config, 'query', 'The search'),
            'modelTypes' => 'cards',
            'idBoards' => $boards === [] ? 'mine' : implode(',', $boards),
            'cards_limit' => $this->limit($config, 25),
            'card_fields' => 'id,name,desc,shortUrl,idList,idBoard,due,dueComplete,closed,idLabels,idMembers,dateLastActivity',
        ]);
        $cards = array_values(array_filter((array) ($found['cards'] ?? []), 'is_array'));

        return ['cards' => array_map($this->shapeCard(...), $cards), 'count' => count($cards)];
    }
}
