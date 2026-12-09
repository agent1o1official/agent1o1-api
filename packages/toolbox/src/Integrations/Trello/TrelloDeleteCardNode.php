<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Card', 'Deletes a card for good. Archiving keeps it; this does not.', ActionEffect::Destructive)]
class TrelloDeleteCardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');

        $this->trello($run, $config, 'DELETE', "/cards/{$id}");

        return ['deleted' => true, 'card_id' => $id];
    }
}
