<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Nodes\Support\FilePayload;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Download Signed Document', 'Downloads the signed document as one PDF, to file in Drive, attach to an email or keep as a record.', ActionEffect::Read)]
class DropboxSignDownloadFilesNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'signature_request_id' => Field::required(Field::text('Request ID', 'From a send step or List Signature Requests.', 'fa5c8a0b0f492d768749333ad6fcc214c111e967')),
            'filename' => Field::advanced(Field::text('File name', null, 'signed-agreement.pdf')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requestId($config);
        $document = $this->dropboxSignClient($run, $config)->document("/signature_request/files/{$id}", ['file_type' => 'pdf']);

        $name = preg_replace('/[^\w. -]/u', '_', trim((string) ($config['filename'] ?? ''))) ?: "signed-{$id}.pdf";
        $file = FilePayload::make($document->content, str_ends_with(strtolower($name), '.pdf') ? $name : $name.'.pdf', 'application/pdf');

        return ['file' => $file, 'size' => $file['size'], 'signature_request_id' => $id];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'file' => ['title' => 'Signed PDF', 'description' => 'The document as a file: filename, mime_type, size and content_base64. Attach it with {{ nodes.download.file }}.'],
                'size' => ['title' => 'Size', 'description' => 'The file size in bytes.'],
                'signature_request_id' => ['title' => 'Request ID', 'description' => 'The request it came from.'],
            ],
        ];
    }
}
