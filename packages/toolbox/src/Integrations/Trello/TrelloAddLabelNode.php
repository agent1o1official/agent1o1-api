<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Label to Card', 'Puts a label on a card.', ActionEffect::Write)]
class TrelloAddLabelNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'board_id' => $this->boardField(),
            'label_id' => Field::required(Field::dynamic('Label', 'trello.labels', null, 'Urgent', dependsOn: ['board_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $label = $this->id($config, 'label_id', 'The label');

        $this->trello($run, $config, 'POST', "/cards/{$id}/idLabels", [], ['value' => $label]);

        return ['added' => true, 'card_id' => $id, 'label_id' => $label];
    }
}
