<?php

namespace App\Nodes\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create List', 'Creates a list.', ActionEffect::Write)]
class KlaviyoCreateListNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeList((array) data_get((array) $this->klaviyo($run, $config, 'POST', '/lists/', ['data' => ['type' => 'list', 'attributes' => ['name' => $this->requiredString($config, 'name', 'The name')]]]), 'data', []));
    }
}
