<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Merge Fields', 'Lists the fields an audience keeps about each person, with their tags (FNAME, LNAME, your own).', ActionEffect::Read)]
class MailchimpListMergeFieldsNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->listAll($run, $config, '/lists/'.$this->listId($config).'/merge-fields', 'merge_fields', [], 1000);

        return ['merge_fields' => array_map(fn (array $field): array => ['id' => $field['merge_id'] ?? null, 'tag' => $field['tag'] ?? null, 'name' => $field['name'] ?? null, 'type' => $field['type'] ?? null, 'required' => $field['required'] ?? false, 'default_value' => $field['default_value'] ?? null], $fields), 'count' => count($fields)];
    }
}
