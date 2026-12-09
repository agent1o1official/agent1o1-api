<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * A file's text: Google Docs and Slides as plain text, Sheets as CSV, and
 * text files as they are. Binary files (PDFs, images, Office files) can't
 * be read as text and are refused.
 */
#[Node('Read File Text', 'Reads a file\'s text: Google Docs and Slides as plain text, Sheets as CSV, text files as they are.', ActionEffect::Read)]
class GoogleDriveExportFileNode extends AbstractGoogleDriveNode
{
    private const array EXPORTS = [
        'application/vnd.google-apps.document' => 'text/plain',
        'application/vnd.google-apps.presentation' => 'text/plain',
        'application/vnd.google-apps.spreadsheet' => 'text/csv',
    ];

    private const array TEXT_TYPES = ['application/json', 'application/xml', 'application/x-yaml', 'application/yaml'];

    private const int MAX_CHARS = 200000;

    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick a file, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = rawurlencode((string) $config['file_id']);
        $file = $this->get($run, "/files/{$id}", $config, ['fields' => 'id,name,mimeType,modifiedTime,webViewLink']);
        $mimeType = (string) ($file['mimeType'] ?? '');

        $content = match (true) {
            isset(self::EXPORTS[$mimeType]) => $this->getText($run, "/files/{$id}/export", $config, ['mimeType' => self::EXPORTS[$mimeType]]),
            Str::startsWith($mimeType, 'text/') || in_array($mimeType, self::TEXT_TYPES, true) => $this->getText($run, "/files/{$id}", $config, ['alt' => 'media']),
            default => throw new RuntimeException("Can't read [{$mimeType}] files as text."),
        };

        return [
            'id' => $file['id'] ?? $config['file_id'],
            'name' => $file['name'] ?? null,
            'mime_type' => $mimeType,
            'modified_time' => $file['modifiedTime'] ?? null,
            'url' => $file['webViewLink'] ?? null,
            'content' => Str::limit($content, self::MAX_CHARS),
        ];
    }
}
