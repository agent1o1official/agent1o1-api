<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Gets a contact by email or id, with their fields and lists.', ActionEffect::Read)]
class BrevoGetContactNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeContact((array) $this->brevo($run, $config, 'GET', $this->contactPath($config)));
    }
}
