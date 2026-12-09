<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Request Type Fields', 'Lists the fields a request type asks for, and which are required.', ActionEffect::Read)]
class JiraGetRequestTypeFieldsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'service_desk' => Field::required(Field::dynamic('Service desk', 'jira.service_desks', 'Pick a service desk, or give its id.', '1')),
            'request_type' => Field::required(Field::dynamic('Request type', 'jira.request_types', 'Pick a request type, or give its id.', '10', uses: ['service_desk'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $answer = $this->request($run, $config, 'GET', '/servicedesk/'.rawurlencode($this->requiredString($config, 'service_desk', 'The service desk')).'/requesttype/'.rawurlencode($this->requiredString($config, 'request_type', 'The request type')).'/field', [], null, 'servicedesk');

        $fields = array_values(array_map(fn (array $field): array => [
            'id' => $field['fieldId'] ?? null,
            'name' => $field['name'] ?? null,
            'description' => $field['description'] ?? null,
            'required' => $field['required'] ?? false,
            'type' => data_get($field, 'jiraSchema.type'),
            'valid_values' => array_values(array_map(fn (array $value): mixed => $value['label'] ?? $value['value'] ?? null, array_filter((array) ($field['validValues'] ?? []), 'is_array'))),
        ], array_filter((array) ($answer['requestTypeFields'] ?? []), 'is_array')));

        return ['fields' => $fields, 'count' => count($fields)];
    }
}
