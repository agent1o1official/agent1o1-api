<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Assign Member to Card', 'Adds a person to a card.', ActionEffect::Write)]
class TrelloAddMemberNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'board_id' => $this->boardField(),
            'member_id' => Field::required(Field::dynamic('Member', 'trello.members', null, 'Ada', dependsOn: ['board_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $member = $this->id($config, 'member_id', 'The member');

        $this->trello($run, $config, 'POST', "/cards/{$id}/idMembers", [], ['value' => $member]);

        return ['added' => true, 'card_id' => $id, 'member_id' => $member];
    }
}
