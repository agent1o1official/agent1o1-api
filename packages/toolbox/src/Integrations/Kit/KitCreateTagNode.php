<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Tag', 'Creates a tag (or returns the one that already has that name).', ActionEffect::Write)]
class KitCreateTagNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'customer')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = (array) data_get((array) $this->kit($run, $config, 'POST', '/tags', ['name' => $this->requiredString($config, 'name', 'The name')]), 'tag', []);

        return ['id' => $tag['id'] ?? null, 'name' => $tag['name'] ?? null, 'created_at' => $tag['created_at'] ?? null];
    }
}
