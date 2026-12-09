<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Copy File', 'Makes a copy of a file, for example to fill in a template.', ActionEffect::Write)]
class GoogleDriveCopyFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick the file to copy, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
            'name' => Field::text('Name of the copy', 'Leave empty to use "Copy of ..." and the original name.', 'Contract - Acme'),
            'parent_id' => Field::dynamic('Folder for the copy', 'google_drive.folders', 'Leave empty to keep it next to the original.', '1AbCdEfGhIjKlMnOp'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $parent = trim((string) ($config['parent_id'] ?? ''));
        $name = trim((string) ($config['name'] ?? ''));

        return $this->post(
            $run,
            '/files/'.rawurlencode((string) $config['file_id']).'/copy?supportsAllDrives=true&fields='.rawurlencode(self::FILE_FIELDS),
            $config,
            array_filter([
                'name' => $name !== '' ? $name : null,
                'parents' => $parent !== '' ? [$parent] : null,
            ]),
        );
    }
}
