<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Workspaces', 'Lists the account\'s workspaces with their form counts.', ActionEffect::Read)]
class TypeformListWorkspacesNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->typeform($run, $config, 'GET', '/workspaces', query: ['page_size' => $this->limit($config, 50, 200)]);
        $items = array_values(array_filter((array) ($result['items'] ?? []), 'is_array'));

        return ['workspaces' => array_map(fn (array $workspace): array => ['id' => $workspace['id'] ?? null, 'name' => $workspace['name'] ?? null, 'form_count' => data_get($workspace, 'forms.count'), 'shared' => $workspace['shared'] ?? false, 'default' => $workspace['default'] ?? false], $items), 'count' => count($items)];
    }
}
