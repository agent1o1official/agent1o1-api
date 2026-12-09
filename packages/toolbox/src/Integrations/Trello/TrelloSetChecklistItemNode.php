<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Tick or Untick Checklist Item', 'Marks a checklist item done or not done.', ActionEffect::Write)]
class TrelloSetChecklistItemNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'item_id' => Field::required(Field::text('Item id', 'From Get Card.')),
            'state' => Field::select('Mark as', ['complete' => 'Done', 'incomplete' => 'Not done'], null, 'complete'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $item = $this->id($config, 'item_id', 'The item');
        $state = ($config['state'] ?? 'complete') === 'incomplete' ? 'incomplete' : 'complete';

        $this->trello($run, $config, 'PUT', "/cards/{$id}/checkItem/{$item}", [], ['state' => $state]);

        return ['card_id' => $id, 'item_id' => $item, 'done' => $state === 'complete'];
    }
}
