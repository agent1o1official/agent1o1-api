<?php

namespace Agent1o1\Toolbox\Integrations\DocuSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Nodes\Support\FilePayload;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Download Signed Document', 'Downloads the signed document as one PDF, to file in Drive, attach to an email or keep as a record.', ActionEffect::Read)]
class DocuSignDownloadDocumentNode extends AbstractDocuSignNode
{
    protected function configFields(): array
    {
        return [
            ...$this->accountFields(),
            'envelope_id' => Field::required(Field::text('Envelope ID', 'From a send step or List Envelopes.', 'a1b2c3d4-0000-0000-0000-000000000000')),
            'include_certificate' => Field::advanced(Field::boolean('Include the certificate of completion', 'Adds DocuSign’s record of who signed and when, as a final page.', false)),
            'filename' => Field::advanced(Field::text('File name', null, 'signed-agreement.pdf')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->envelopeId($config);
        $document = $this->docuSignClient($run, $config)->document($this->root($run, $config)."/envelopes/{$id}/documents/combined", ['certificate' => (bool) ($config['include_certificate'] ?? false) ? 'true' : null]);

        $name = preg_replace('/[^\w. -]/u', '_', trim((string) ($config['filename'] ?? ''))) ?: "signed-{$id}.pdf";
        $file = FilePayload::make($document->content, str_ends_with(strtolower($name), '.pdf') ? $name : $name.'.pdf', 'application/pdf');

        return ['file' => $file, 'size' => $file['size'], 'envelope_id' => $id];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'file' => ['title' => 'Signed PDF', 'description' => 'The document as a file: filename, mime_type, size and content_base64. Attach it with {{ nodes.download.file }}.'],
                'size' => ['title' => 'Size', 'description' => 'The file size in bytes.'],
                'envelope_id' => ['title' => 'Envelope ID', 'description' => 'The envelope it came from.'],
            ],
        ];
    }
}
