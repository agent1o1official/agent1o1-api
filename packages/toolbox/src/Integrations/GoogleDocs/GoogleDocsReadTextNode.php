<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;

#[Node('Read Text', 'Reads a document as plain text, including the text in its tables.', ActionEffect::Read)]
#[Trigger('Google Docs: Document updated', 'Starts the flow when a document is edited, with its new text. Use "Group events" to wait for a pause in typing.', pollMinutes: 10)]
class GoogleDocsReadTextNode extends AbstractGoogleDocsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    private const int MAX_CHARS = 200_000;

    protected function configFields(): array
    {
        return [
            'document_id' => Field::required(Field::dynamic('Document', 'google_docs.documents', 'Pick a document, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $document = $this->get($run, '/documents/'.rawurlencode((string) $config['document_id']), $config);
        $text = $this->textOf((array) ($document['body']['content'] ?? []));

        return [
            'document_id' => $document['documentId'] ?? $config['document_id'],
            'title' => $document['title'] ?? null,
            'revision_id' => $document['revisionId'] ?? null,
            'text' => Str::limit($text, self::MAX_CHARS, ''),
            'truncated' => mb_strlen($text) > self::MAX_CHARS,
        ];
    }

    /**
     * The document itself, as one item, once it has a revision.
     */
    public function triggerItems(array $output, array $config): array
    {
        return isset($output['revision_id']) && $output['revision_id'] !== '' ? [$output] : [];
    }

    /**
     * Each revision of the document is a new item.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['revision_id']) ? ($item['document_id'] ?? '').':'.$item['revision_id'] : '';
    }

    /**
     * The text of a document body's elements: paragraphs, then table cells
     * row by row (cells tab-separated), nested tables included.
     *
     * @param  list<array<string, mixed>>  $elements
     */
    private function textOf(array $elements): string
    {
        $text = '';

        foreach ($elements as $element) {
            if (isset($element['paragraph'])) {
                foreach ((array) ($element['paragraph']['elements'] ?? []) as $part) {
                    $text .= $part['textRun']['content'] ?? '';
                }
            } elseif (isset($element['table'])) {
                foreach ((array) ($element['table']['tableRows'] ?? []) as $row) {
                    $cells = array_map(
                        fn (array $cell): string => trim($this->textOf((array) ($cell['content'] ?? []))),
                        (array) ($row['tableCells'] ?? []),
                    );

                    $text .= implode("\t", $cells)."\n";
                }
            }
        }

        return $text;
    }
}
