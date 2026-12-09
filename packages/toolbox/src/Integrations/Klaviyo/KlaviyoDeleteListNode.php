<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete List', 'Deletes a list (its profiles stay in Klaviyo).', ActionEffect::Destructive)]
class KlaviyoDeleteListNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resourceId($config, 'list_id', 'The list');

        $this->klaviyo($run, $config, 'DELETE', "/lists/{$id}/");

        return ['deleted' => true, 'list_id' => $id];
    }
}
