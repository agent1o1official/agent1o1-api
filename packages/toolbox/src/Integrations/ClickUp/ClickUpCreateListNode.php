<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create List', 'Creates a list in a folder, or straight in a space.', ActionEffect::Write)]
class ClickUpCreateListNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'space_id' => Field::required(Field::dynamic('Space', 'clickup.spaces', null, 'Marketing', dependsOn: ['workspace_id'])),
            'folder_id' => Field::advanced(Field::dynamic('Folder', 'clickup.folders', 'Leave empty to put it straight in the space.', 'Campaigns', dependsOn: ['space_id'])),
            'name' => Field::required(Field::text('Name', null, 'Q2 launch')),
            'content' => Field::textarea('Description'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $path = filled($config['folder_id'] ?? null) ? '/folder/'.$this->numericId($config, 'folder_id', 'The folder').'/list' : '/space/'.$this->numericId($config, 'space_id', 'The space').'/list';
        $list = $this->clickup($run, $config, 'POST', $path, [], ['name' => $this->requiredString($config, 'name', 'The name'), 'content' => filled($config['content'] ?? null) ? (string) $config['content'] : null]);

        return ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null];
    }
}
