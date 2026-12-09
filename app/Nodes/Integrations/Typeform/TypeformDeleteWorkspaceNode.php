<?php

namespace App\Nodes\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Workspace', 'Deletes an empty workspace.', ActionEffect::Destructive)]
class TypeformDeleteWorkspaceNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required(Field::dynamic('Workspace', 'typeform.workspaces', 'It must have no forms in it.', 'Marketing')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'workspace_id', 'The workspace');

        $this->typeform($run, $config, 'DELETE', '/workspaces/'.rawurlencode($id));

        return ['deleted' => true, 'workspace_id' => $id];
    }
}
