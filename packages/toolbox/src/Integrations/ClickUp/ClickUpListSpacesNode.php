<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Spaces', 'Lists the spaces of a workspace.', ActionEffect::Read)]
class ClickUpListSpacesNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required($this->workspaceField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $spaces = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', '/team/'.$this->numericId($config, 'workspace_id', 'The workspace').'/space', ['archived' => false])['spaces'] ?? []), 'is_array'));

        return ['spaces' => array_map(fn (array $space): array => ['id' => $space['id'] ?? null, 'name' => $space['name'] ?? null, 'private' => (bool) ($space['private'] ?? false)], $spaces), 'count' => count($spaces)];
    }
}
