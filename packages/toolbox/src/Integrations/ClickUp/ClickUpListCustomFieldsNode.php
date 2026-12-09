<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Custom Fields', 'Lists the custom fields available on a list, with their ids and types.', ActionEffect::Read)]
class ClickUpListCustomFieldsNode extends AbstractClickUpNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['list_id'],
            'properties' => [
                ...$this->credentialFields(),
                'workspace_id' => $this->workspaceField(),
                ...$this->locationFields(),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', '/list/'.$this->numericId($config, 'list_id', 'The list').'/field')['fields'] ?? []), 'is_array'));

        return ['fields' => array_map(fn (array $field): array => ['id' => $field['id'] ?? null, 'name' => $field['name'] ?? null, 'type' => $field['type'] ?? null, 'options' => array_values(array_map(fn (array $option): array => ['id' => $option['id'] ?? null, 'name' => $option['name'] ?? $option['label'] ?? null], array_filter((array) data_get($field, 'type_config.options', []), 'is_array')))], $fields), 'count' => count($fields)];
    }
}
