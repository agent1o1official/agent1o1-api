<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Folders', 'Lists the folders of a space, with their lists.', ActionEffect::Read)]
class ClickUpListFoldersNode extends AbstractClickUpNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'space_id' => Field::required(Field::dynamic('Space', 'clickup.spaces', null, 'Marketing', dependsOn: ['workspace_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $folders = array_values(array_filter((array) ($this->clickup($run, $config, 'GET', '/space/'.$this->numericId($config, 'space_id', 'The space').'/folder', ['archived' => false])['folders'] ?? []), 'is_array'));

        return ['folders' => array_map(fn (array $folder): array => ['id' => $folder['id'] ?? null, 'name' => $folder['name'] ?? null, 'lists' => array_values(array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null], array_filter((array) ($folder['lists'] ?? []), 'is_array')))], $folders), 'count' => count($folders)];
    }
}
