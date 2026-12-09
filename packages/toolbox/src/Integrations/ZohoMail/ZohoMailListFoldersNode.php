<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Folders', 'Lists the folders of the mail account, with their ids.', ActionEffect::Read)]
class ZohoMailListFoldersNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $folders = (array) ($this->account($run, $config, 'GET', '/folders')['data'] ?? []);

        return ['folders' => array_map(fn (array $folder): array => ['id' => isset($folder['folderId']) ? (string) $folder['folderId'] : null, 'name' => $folder['folderName'] ?? null, 'type' => $folder['folderType'] ?? null, 'path' => $folder['path'] ?? null, 'unread' => isset($folder['unreadCount']) ? (int) $folder['unreadCount'] : null, 'messages' => isset($folder['messageCount']) ? (int) $folder['messageCount'] : null], array_values(array_filter($folders, 'is_array'))), 'count' => count($folders)];
    }
}
