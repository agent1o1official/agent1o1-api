<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Append Text', 'Appends text to the end of a Google Doc.', ActionEffect::Write)]
class GoogleDocsAppendTextNode extends AbstractGoogleDocsNode
{
    protected function configFields(): array
    {
        return [
            'document_id' => Field::required(Field::dynamic('Document', 'google_docs.documents', 'Pick a document, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'text' => Field::required(Field::textarea('Text', 'Added to the end of the document.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, "/documents/{$config['document_id']}:batchUpdate", $config, [
            'requests' => [
                [
                    'insertText' => [
                        'endOfSegmentLocation' => ['segmentId' => ''],
                        'text' => $config['text'],
                    ],
                ],
            ],
        ]);
    }
}
