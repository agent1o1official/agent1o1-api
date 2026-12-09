<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Tag', 'Creates a tag in a workspace.', ActionEffect::Write)]
class AsanaCreateTagNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'name' => Field::required(Field::text('Name', null, 'Urgent')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = (array) $this->asana($run, $config, 'POST', '/tags', [], ['name' => $this->requiredString($config, 'name', 'The name'), 'workspace' => $this->workspace($run, $config)])['data'];

        return ['id' => $tag['gid'] ?? null, 'name' => $tag['name'] ?? null];
    }
}
