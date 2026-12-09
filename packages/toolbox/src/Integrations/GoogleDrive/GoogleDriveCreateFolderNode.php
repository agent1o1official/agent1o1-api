<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Folder', 'Creates a folder, in My Drive or inside another folder.', ActionEffect::Write)]
class GoogleDriveCreateFolderNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Folder name', null, 'Invoices 2026')),
            'parent_id' => Field::dynamic('Parent folder', 'google_drive.folders', 'Leave empty to create it in My Drive.', '1AbCdEfGhIjKlMnOp'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $parent = trim((string) ($config['parent_id'] ?? ''));

        return $this->post($run, '/files?supportsAllDrives=true&fields='.rawurlencode(self::FILE_FIELDS), $config, array_filter([
            'name' => $config['name'],
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => $parent !== '' ? [$parent] : null,
        ]));
    }
}
