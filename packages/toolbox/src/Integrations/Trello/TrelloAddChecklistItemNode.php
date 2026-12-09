<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Checklist Item', 'Adds an item to a checklist.', ActionEffect::Write)]
class TrelloAddChecklistItemNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'checklist_id' => Field::required(Field::text('Checklist id', 'From Add Checklist to Card or Get Card.')),
            'name' => Field::required(Field::text('Item')),
            'checked' => Field::advanced(Field::boolean('Already done', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'checklist_id', 'The checklist');
        $item = $this->trello($run, $config, 'POST', "/checklists/{$id}/checkItems", [], ['name' => $this->requiredString($config, 'name', 'The item'), 'checked' => (bool) ($config['checked'] ?? false)]);

        return ['id' => $item['id'] ?? null, 'name' => $item['name'] ?? null, 'done' => ($item['state'] ?? '') === 'complete'];
    }
}
