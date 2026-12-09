<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Fields', 'Lists a module\'s fields with their API names, types and picklist values.', ActionEffect::Read)]
class ZohoListFieldsNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'module' => Field::required(Field::dynamic('Module', 'zoho.modules', null, 'Leads', allowCustom: true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $module = $this->apiName((string) ($config['module'] ?? ''));
        $fields = array_values(array_filter((array) ($this->zoho($run, $config, 'GET', '/settings/fields', ['module' => $module])['fields'] ?? []), 'is_array'));

        return ['fields' => array_map(fn (array $field): array => ['api_name' => $field['api_name'] ?? null, 'label' => $field['field_label'] ?? null, 'type' => $field['data_type'] ?? null, 'required' => (bool) ($field['system_mandatory'] ?? false), 'values' => array_values(array_map(fn (array $value): string => (string) ($value['actual_value'] ?? $value['display_value'] ?? ''), array_filter((array) ($field['pick_list_values'] ?? []), 'is_array')))], $fields), 'count' => count($fields)];
    }
}
