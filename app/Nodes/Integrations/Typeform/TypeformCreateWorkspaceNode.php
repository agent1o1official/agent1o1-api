<?php

namespace App\Nodes\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create Workspace', 'Creates a workspace to keep forms in.', ActionEffect::Write)]
class TypeformCreateWorkspaceNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Marketing')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $workspace = (array) $this->typeform($run, $config, 'POST', '/workspaces', ['name' => $this->requiredString($config, 'name', 'The name')]);

        return ['id' => $workspace['id'] ?? null, 'name' => $workspace['name'] ?? null];
    }
}
