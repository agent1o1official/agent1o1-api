<?php

namespace App\Nodes\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Contact', 'Gets a contact by email or id, with their fields and lists.', ActionEffect::Read)]
class BrevoGetContactNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeContact((array) $this->brevo($run, $config, 'GET', $this->contactPath($config)));
    }
}
