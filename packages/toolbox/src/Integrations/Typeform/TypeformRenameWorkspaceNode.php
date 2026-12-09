<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Rename Workspace', 'Renames a workspace.', ActionEffect::Write)]
class TypeformRenameWorkspaceNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => Field::required(Field::dynamic('Workspace', 'typeform.workspaces', null, 'Marketing')),
            'name' => Field::required(Field::text('New name')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = rawurlencode($this->requiredString($config, 'workspace_id', 'The workspace'));
        $name = $this->requiredString($config, 'name', 'The new name');

        $this->typeform($run, $config, 'PATCH', "/workspaces/{$id}", [['op' => 'replace', 'path' => '/name', 'value' => $name]]);

        return ['id' => rawurldecode($id), 'name' => $name];
    }
}
