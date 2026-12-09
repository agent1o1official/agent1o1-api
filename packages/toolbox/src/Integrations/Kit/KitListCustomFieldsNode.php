<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Custom Fields', 'Lists the custom subscriber fields of the account.', ActionEffect::Read)]
class KitListCustomFieldsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->listAll($run, $config, '/custom_fields', 'custom_fields', [], 1000);

        return ['custom_fields' => array_map(fn (array $field): array => ['id' => $field['id'] ?? null, 'key' => $field['key'] ?? null, 'label' => $field['label'] ?? null], $fields), 'count' => count($fields)];
    }
}
