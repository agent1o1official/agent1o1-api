<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Checklist Item', 'Adds an item to a checklist.', ActionEffect::Write)]
class ClickUpAddChecklistItemNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'checklist_id' => Field::required(Field::text('Checklist id', 'From Add Checklist to Task or Get Task.')),
            'name' => Field::required(Field::text('Item')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $checklist = $this->requiredString($config, 'checklist_id', 'The checklist');

        if (preg_match('/^[A-Za-z0-9-]+$/', $checklist) !== 1) {
            throw new InvalidArgumentException('The checklist is not a ClickUp checklist id.');
        }

        $result = (array) ($this->clickup($run, $config, 'POST', "/checklist/{$checklist}/checklist_item", [], ['name' => $this->requiredString($config, 'name', 'The item')])['checklist'] ?? []);

        return ['checklist_id' => $checklist, 'items' => count((array) ($result['items'] ?? []))];
    }
}
