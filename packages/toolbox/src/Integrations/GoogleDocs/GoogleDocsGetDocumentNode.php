<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Document', 'Fetches the contents of a Google Doc.', ActionEffect::Read)]
class GoogleDocsGetDocumentNode extends AbstractGoogleDocsNode
{
    protected function configFields(): array
    {
        return [
            'document_id' => Field::required(Field::dynamic('Document', 'google_docs.documents', 'Pick a document, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, "/documents/{$config['document_id']}", $config);
    }
}
