<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Themes', 'Lists the themes of the account (colours and fonts) to apply to a form.', ActionEffect::Read)]
class TypeformListThemesNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->typeform($run, $config, 'GET', '/themes', query: ['page_size' => $this->limit($config, 50, 200)]);
        $items = array_values(array_filter((array) ($result['items'] ?? []), 'is_array'));

        return ['themes' => array_map(fn (array $theme): array => ['id' => $theme['id'] ?? null, 'name' => $theme['name'] ?? null, 'font' => $theme['font'] ?? null, 'visibility' => $theme['visibility'] ?? null], $items), 'count' => count($items)];
    }
}
