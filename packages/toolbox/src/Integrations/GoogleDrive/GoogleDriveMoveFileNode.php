<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Move File', 'Moves a file or folder into another folder.', ActionEffect::Write)]
class GoogleDriveMoveFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick the file to move, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
            'destination_id' => Field::required(Field::dynamic('Move to folder', 'google_drive.folders', 'The folder it ends up in.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = rawurlencode((string) $config['file_id']);
        $current = $this->get($run, "/files/{$id}", $config, ['fields' => 'parents', 'supportsAllDrives' => 'true']);

        $query = http_build_query(array_filter([
            'addParents' => $config['destination_id'],
            'removeParents' => implode(',', (array) ($current['parents'] ?? [])) ?: null,
            'supportsAllDrives' => 'true',
            'fields' => self::FILE_FIELDS,
        ]));

        return $this->patch($run, "/files/{$id}?{$query}", $config);
    }
}
