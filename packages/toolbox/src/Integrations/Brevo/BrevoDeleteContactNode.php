<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Deletes a contact and their history. This can\'t be undone.', ActionEffect::Destructive)]
class BrevoDeleteContactNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $path = $this->contactPath($config);

        $this->brevo($run, $config, 'DELETE', $path);

        return ['deleted' => true, 'contact' => trim((string) $config['contact'])];
    }
}
