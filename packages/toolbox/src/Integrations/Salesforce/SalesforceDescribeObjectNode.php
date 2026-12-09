<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Describe Object', 'Lists an object\'s fields with their API names, types and picklist values.', ActionEffect::Read)]
class SalesforceDescribeObjectNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Opportunity', allowCustom: true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $found = $this->salesforce($run, $config, 'GET', "/sobjects/{$object}/describe");
        $fields = array_values(array_filter((array) ($found['fields'] ?? []), 'is_array'));

        return ['name' => $found['name'] ?? $object, 'label' => $found['label'] ?? null, 'fields' => array_map(fn (array $field): array => ['name' => $field['name'] ?? null, 'label' => $field['label'] ?? null, 'type' => $field['type'] ?? null, 'required' => ! ($field['nillable'] ?? true) && ($field['createable'] ?? false) && ! ($field['defaultedOnCreate'] ?? false), 'values' => array_values(array_map(fn (array $option): string => (string) ($option['value'] ?? ''), array_filter((array) ($field['picklistValues'] ?? []), fn (mixed $option): bool => is_array($option) && ($option['active'] ?? false))))], $fields), 'count' => count($fields)];
    }
}
