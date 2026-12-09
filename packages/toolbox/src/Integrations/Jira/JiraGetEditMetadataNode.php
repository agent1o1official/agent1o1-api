<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Edit Metadata', 'Lists the fields an issue can be edited with, and the values each allows.', ActionEffect::Read)]
class JiraGetEditMetadataNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = [];

        foreach ($this->editMeta($run, $config, $this->issueKey($config)) as $id => $field) {
            $fields[] = [
                'id' => (string) $id,
                'name' => $field['name'] ?? null,
                'required' => $field['required'] ?? false,
                'type' => data_get($field, 'schema.type'),
                'operations' => array_values((array) ($field['operations'] ?? [])),
                'allowed_values' => array_values(array_slice(array_map(fn (mixed $value): mixed => is_array($value) ? ($value['name'] ?? $value['value'] ?? $value['id'] ?? null) : $value, (array) ($field['allowedValues'] ?? [])), 0, 50)),
            ];
        }

        return ['fields' => $fields, 'count' => count($fields)];
    }
}
