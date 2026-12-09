<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Checklist to Card', 'Adds a checklist to a card, with its first items.', ActionEffect::Write)]
class TrelloCreateChecklistNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'name' => Field::required(Field::text('Name', null, 'Launch steps')),
            'items' => Field::list('Items', 'One item per row.', 'Write the email'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $items = array_values(array_filter(array_map(fn (mixed $item): string => trim((string) $item), (array) ($config['items'] ?? []))));
        $checklist = $this->trello($run, $config, 'POST', '/checklists', [], ['idCard' => $id, 'name' => $this->requiredString($config, 'name', 'The name')]);

        foreach ($items as $item) {
            $this->trello($run, $config, 'POST', '/checklists/'.$this->id($checklist, 'id', 'The checklist').'/checkItems', [], ['name' => $item]);
        }

        return ['id' => $checklist['id'] ?? null, 'name' => $checklist['name'] ?? null, 'card_id' => $id, 'items_added' => count($items)];
    }
}
