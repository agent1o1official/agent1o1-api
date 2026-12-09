<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists', 'Lists the lists of a folder, or the lists that sit straight in a space.', ActionEffect::Read)]
class ClickUpListListsNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'space_id' => Field::required(Field::dynamic('Space', 'clickup.spaces', null, 'Marketing', dependsOn: ['workspace_id'])),
            'folder_id' => Field::advanced(Field::dynamic('Folder', 'clickup.folders', 'Leave empty for lists straight in the space.', 'Campaigns', dependsOn: ['space_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $path = filled($config['folder_id'] ?? null) ? '/folder/'.$this->numericId($config, 'folder_id', 'The folder').'/list' : '/space/'.$this->numericId($config, 'space_id', 'The space').'/list';
        $lists = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', $path, ['archived' => false])['lists'] ?? []), 'is_array'));

        return ['lists' => array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'task_count' => $list['task_count'] ?? null], $lists), 'count' => count($lists)];
    }
}
