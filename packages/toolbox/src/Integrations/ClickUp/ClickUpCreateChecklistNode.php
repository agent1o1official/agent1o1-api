<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Checklist to Task', 'Adds a checklist to a task, with its first items.', ActionEffect::Write)]
class ClickUpCreateChecklistNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
            'name' => Field::required(Field::text('Name', null, 'Launch steps')),
            'items' => Field::list('Items', 'One item per row.', 'Write the email'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->taskId($config);
        $items = array_values(array_filter(array_map(fn (mixed $item): string => trim((string) $item), (array) ($config['items'] ?? []))));
        $checklist = (array) ($this->clickup($run, $config, 'POST', "/task/{$id}/checklist", [], ['name' => $this->requiredString($config, 'name', 'The name')])['checklist'] ?? []);
        $checklistId = preg_match('/^[A-Za-z0-9-]+$/', (string) ($checklist['id'] ?? '')) === 1 ? (string) $checklist['id'] : null;

        foreach ($checklistId === null ? [] : $items as $item) {
            $this->clickup($run, $config, 'POST', "/checklist/{$checklistId}/checklist_item", [], ['name' => $item]);
        }

        return ['id' => $checklistId, 'name' => $checklist['name'] ?? null, 'task_id' => $id, 'items_added' => $checklistId === null ? 0 : count($items)];
    }
}
