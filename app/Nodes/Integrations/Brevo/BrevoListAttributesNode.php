<?php

namespace App\Nodes\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Contact Fields', 'Lists the contact fields (attributes) the account has, with their types.', ActionEffect::Read)]
class BrevoListAttributesNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $attributes = array_values(array_filter((array) data_get((array) $this->brevo($run, $config, 'GET', '/contacts/attributes'), 'attributes', []), 'is_array'));

        return ['attributes' => array_map(fn (array $attribute): array => ['name' => $attribute['name'] ?? null, 'category' => $attribute['category'] ?? null, 'type' => $attribute['type'] ?? null], $attributes), 'count' => count($attributes)];
    }
}
