<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Upload File', 'Creates a text file (a note, CSV, JSON or HTML page) in Drive.', ActionEffect::Write)]
class GoogleDriveUploadFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('File name', 'Include the extension.', 'report.csv')),
            'content' => Field::required(Field::textarea('File content', 'The text the file holds.')),
            'mime_type' => Field::select('File type', [
                'text/plain' => 'Plain text',
                'text/csv' => 'CSV',
                'application/json' => 'JSON',
                'text/html' => 'HTML',
                'text/markdown' => 'Markdown',
            ], null, 'text/plain'),
            'parent_id' => Field::dynamic('Folder', 'google_drive.folders', 'Leave empty to save it in My Drive.', '1AbCdEfGhIjKlMnOp'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $parent = trim((string) ($config['parent_id'] ?? ''));
        $mimeType = (string) ($config['mime_type'] ?? 'text/plain');

        return $this->upload($run, $config, array_filter([
            'name' => $config['name'],
            'mimeType' => $mimeType,
            'parents' => $parent !== '' ? [$parent] : null,
        ]), (string) $config['content'], $mimeType);
    }
}
