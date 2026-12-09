<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get List', 'Reads a list with its statuses, which Create Task and Update Task take by name.', ActionEffect::Read)]
class ClickUpGetListNode extends AbstractClickUpNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['list_id'],
            'properties' => [
                ...$this->credentialFields(),
                'workspace_id' => $this->workspaceField(),
                ...$this->locationFields(),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->clickup($run, $config, 'GET', '/list/'.$this->numericId($config, 'list_id', 'The list'));

        return ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'task_count' => $list['task_count'] ?? null, 'statuses' => array_values(array_map(fn (array $status): array => ['name' => $status['status'] ?? null, 'type' => $status['type'] ?? null], array_filter((array) ($list['statuses'] ?? []), 'is_array'))), 'folder' => data_get($list, 'folder.name'), 'space' => data_get($list, 'space.name')];
    }
}
