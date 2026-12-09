<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Custom Field', 'Sets a custom field on a task. Text and numbers go in as they are; for a dropdown give the option\'s id.', ActionEffect::Write)]
class ClickUpSetCustomFieldNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'task_id' => Field::required(Field::text('Task', 'The task id, from Create Task or List Tasks.', '86abc123')),
            'field_id' => Field::required(Field::text('Field id', 'From List Custom Fields.')),
            'value' => Field::required(Field::text('Value')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->taskId($config);
        $field = $this->requiredString($config, 'field_id', 'The field');

        if (preg_match('/^[A-Za-z0-9-]+$/', $field) !== 1) {
            throw new InvalidArgumentException('The field is not a ClickUp field id: copy it from List Custom Fields.');
        }

        $value = $config['value'] ?? null;

        if ($value === null || $value === '') {
            throw new InvalidArgumentException('The value is required.');
        }

        $this->clickup($run, $config, 'POST', "/task/{$id}/field/{$field}", [], ['value' => is_numeric($value) ? $value + 0 : $value]);

        return ['set' => true, 'task_id' => $id, 'field_id' => $field];
    }
}
