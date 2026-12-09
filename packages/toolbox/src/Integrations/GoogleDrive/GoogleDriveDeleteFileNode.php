<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete File', 'Deletes a file from Google Drive.', ActionEffect::Destructive)]
class GoogleDriveDeleteFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick a file, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->delete($run, "/files/{$config['file_id']}", $config);
    }
}
