<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Mail Folder', 'Creates a mail folder, at the top level or inside another.', ActionEffect::Write)]
class OutlookCreateFolderNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Clients')),
            'parent' => Field::advanced(Field::dynamic('Inside folder', 'outlook.folders', 'Leave empty for the top level.', 'inbox')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->requiredText($config, 'name', 'The name');
        $path = filled($config['parent'] ?? null) ? '/me/mailFolders/'.rawurlencode(trim((string) $config['parent'])).'/childFolders' : '/me/mailFolders';
        $folder = $this->post($run, $path, $config, ['displayName' => $name]);

        return ['id' => $folder['id'] ?? null, 'name' => $folder['displayName'] ?? $name, 'parent_id' => $folder['parentFolderId'] ?? null];
    }
}
