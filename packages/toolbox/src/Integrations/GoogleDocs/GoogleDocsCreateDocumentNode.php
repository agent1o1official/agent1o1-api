<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Document', 'Creates a new Google Doc.', ActionEffect::Write)]
class GoogleDocsCreateDocumentNode extends AbstractGoogleDocsNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', null, 'Meeting notes')),
            'content' => Field::textarea('Content', 'Text the new document starts with. Leave empty for a blank document.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $document = $this->post($run, '/documents', $config, [
            'title' => $config['title'],
        ]);

        $content = (string) ($config['content'] ?? '');

        if ($content !== '') {
            $this->post($run, '/documents/'.rawurlencode((string) $document['documentId']).':batchUpdate', $config, [
                'requests' => [['insertText' => ['location' => ['index' => 1], 'text' => $content]]],
            ]);
        }

        return $document;
    }
}
