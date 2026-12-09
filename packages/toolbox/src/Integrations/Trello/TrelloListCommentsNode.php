<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on a card, newest first.', ActionEffect::Read)]
class TrelloListCommentsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $actions = $this->trello($run, $config, 'GET', '/cards/'.$this->id($config, 'card_id', 'The card').'/actions', ['filter' => 'commentCard', 'limit' => $this->limit($config, 25)]);
        $comments = array_map($this->shapeAction(...), array_values(array_filter($actions, 'is_array')));

        return ['comments' => $comments, 'count' => count($comments)];
    }
}
