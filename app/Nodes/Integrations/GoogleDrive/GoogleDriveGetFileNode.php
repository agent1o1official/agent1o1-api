<?php

namespace App\Nodes\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get File', 'Fetches metadata for a single Google Drive file.', ActionEffect::Read)]
class GoogleDriveGetFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick a file, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->get($run, "/files/{$config['file_id']}", $config, [
            'fields' => '*',
        ]);
    }
}
