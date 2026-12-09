<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Archive All Cards in List', 'Archives every card in a list. Archived cards can be restored from the board menu.', ActionEffect::Destructive)]
class TrelloArchiveAllCardsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => $this->boardField(),
            'list_id' => Field::required($this->listField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'list_id', 'The list');

        $this->trello($run, $config, 'POST', "/lists/{$id}/archiveAllCards");

        return ['archived' => true, 'list_id' => $id];
    }
}
