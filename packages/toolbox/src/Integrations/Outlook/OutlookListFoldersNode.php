<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Mail Folders', 'Lists the mail folders with their unread and total counts.', ActionEffect::Read)]
class OutlookListFoldersNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'parent' => Field::advanced(Field::dynamic('Inside folder', 'outlook.folders', 'Leave empty for the top level.', 'inbox')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $path = filled($config['parent'] ?? null) ? '/me/mailFolders/'.rawurlencode(trim((string) $config['parent'])).'/childFolders' : '/me/mailFolders';
        $found = $this->get($run, $path, $config, ['$top' => 100]);
        $folders = array_map(fn (array $folder): array => ['id' => $folder['id'] ?? null, 'name' => $folder['displayName'] ?? null, 'unread' => $folder['unreadItemCount'] ?? null, 'total' => $folder['totalItemCount'] ?? null, 'children' => $folder['childFolderCount'] ?? null], array_values(array_filter((array) ($found['value'] ?? []), 'is_array')));

        return ['folders' => $folders, 'count' => count($folders)];
    }
}
