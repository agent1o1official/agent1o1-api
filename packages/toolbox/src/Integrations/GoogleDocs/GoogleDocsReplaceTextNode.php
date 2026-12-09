<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Replace Text', 'Replaces every occurrence of some text, such as {{name}} placeholders in a template.', ActionEffect::Write)]
class GoogleDocsReplaceTextNode extends AbstractGoogleDocsNode
{
    protected function configFields(): array
    {
        return [
            'document_id' => Field::required(Field::dynamic('Document', 'google_docs.documents', 'Pick a document, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'replacements' => Field::required(Field::keyValue('Replacements', 'Each row replaces the text on the left with the text on the right, e.g. {{name}} → Ada.')),
            'match_case' => Field::boolean('Match upper and lower case', null, true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $requests = [];

        foreach ((array) $config['replacements'] as $find => $replacement) {
            if ((string) $find === '') {
                continue;
            }

            $requests[] = ['replaceAllText' => [
                'containsText' => ['text' => (string) $find, 'matchCase' => (bool) ($config['match_case'] ?? true)],
                'replaceText' => (string) $replacement,
            ]];
        }

        if ($requests === []) {
            throw new InvalidArgumentException('Google Docs: add at least one text to replace.');
        }

        $response = $this->post($run, '/documents/'.rawurlencode((string) $config['document_id']).':batchUpdate', $config, ['requests' => $requests]);

        return [
            'document_id' => $response['documentId'] ?? $config['document_id'],
            'occurrences_changed' => array_sum(array_map(
                fn (array $reply): int => (int) ($reply['replaceAllText']['occurrencesChanged'] ?? 0),
                (array) ($response['replies'] ?? []),
            )),
        ];
    }
}
