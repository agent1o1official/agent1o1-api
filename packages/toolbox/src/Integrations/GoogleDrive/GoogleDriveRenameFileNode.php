<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Rename File', 'Changes the name and, optionally, the description of a file or folder.', ActionEffect::Write)]
class GoogleDriveRenameFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick a file, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
            'name' => Field::required(Field::text('New name', null, 'Final report')),
            'description' => Field::textarea('Description', 'Leave empty to keep the current description.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $description = trim((string) ($config['description'] ?? ''));

        return $this->patch(
            $run,
            '/files/'.rawurlencode((string) $config['file_id']).'?supportsAllDrives=true&fields='.rawurlencode(self::FILE_FIELDS),
            $config,
            array_filter(['name' => $config['name'], 'description' => $description !== '' ? $description : null]),
        );
    }
}
