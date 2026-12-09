<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Fields', 'Lists the fields issues can have, including custom fields, with their ids.', ActionEffect::Read)]
class JiraListFieldsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'query' => Field::text('Name contains', 'Only fields whose name has this text.'),
            'custom_only' => Field::boolean('Only custom fields'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = array_values(array_filter($this->request($run, $config, 'GET', '/field'), 'is_array'));
        $query = strtolower(trim((string) ($config['query'] ?? '')));

        $fields = array_values(array_filter($fields, fn (array $field): bool => (($config['custom_only'] ?? false) !== true || ($field['custom'] ?? false) === true)
            && ($query === '' || str_contains(strtolower((string) ($field['name'] ?? '')), $query))));

        return ['fields' => array_map(fn (array $field): array => ['id' => $field['id'] ?? null, 'name' => $field['name'] ?? null, 'custom' => $field['custom'] ?? false, 'type' => data_get($field, 'schema.type'), 'searchable' => $field['searchable'] ?? null, 'navigable' => $field['navigable'] ?? null], $fields), 'count' => count($fields)];
    }
}
