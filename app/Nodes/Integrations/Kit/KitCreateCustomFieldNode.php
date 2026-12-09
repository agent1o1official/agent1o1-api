<?php

namespace App\Nodes\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create Custom Field', 'Adds a custom subscriber field.', ActionEffect::Write)]
class KitCreateCustomFieldNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'label' => Field::required(Field::text('Label', null, 'Company')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $field = (array) data_get((array) $this->kit($run, $config, 'POST', '/custom_fields', ['label' => $this->requiredString($config, 'label', 'The label')]), 'custom_field', []);

        return ['id' => $field['id'] ?? null, 'key' => $field['key'] ?? null, 'label' => $field['label'] ?? null];
    }
}
