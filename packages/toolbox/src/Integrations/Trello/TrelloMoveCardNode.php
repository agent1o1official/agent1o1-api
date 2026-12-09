<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move Card', 'Moves a card to another list, on the same board or another.', ActionEffect::Write)]
class TrelloMoveCardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'board_id' => $this->boardField('To board'),
            'list_id' => Field::required($this->listField('To list')),
            'position' => Field::advanced(Field::text('Position', 'top, bottom, or a number. Empty is the bottom.', 'top')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $card = $this->trello($run, $config, 'PUT', "/cards/{$id}", [], [
            'idList' => $this->id($config, 'list_id', 'The list'),
            'idBoard' => filled($config['board_id'] ?? null) ? $this->id($config, 'board_id', 'The board') : null,
            'pos' => $this->position($config),
        ]);

        return $this->shapeCard($card);
    }
}
