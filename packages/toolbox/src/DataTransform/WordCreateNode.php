<?php

namespace Agent1o1\Toolbox\DataTransform;

use Agent1o1\Toolbox\Documents\DocumentRenderer;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Nodes\Support\FilePayload;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Makes a Word document from Markdown: a proposal, a contract draft, meeting
 * notes, a report someone will keep editing. The title, when given, becomes
 * the document's first heading.
 *
 * Built by `DocumentRenderer::docx()`: raw HTML in the Markdown is stripped,
 * so text from an earlier step can't smuggle markup into the file.
 */
#[Node('Create Word Document', 'Makes a Word document (.docx) from Markdown, such as a proposal, meeting notes or a report people will keep editing.', ActionEffect::Read)]
class WordCreateNode extends PureDataNode
{
    private const int MAX_CHARACTERS = 1000000;

    public function icon(): string
    {
        return 'doc-01';
    }

    protected function configFields(): array
    {
        return [
            'content' => Field::required(Field::textarea('Content', 'Markdown: headings, lists, tables, bold and links. Use {{templates}} to build it from earlier steps.')),
            'title' => Field::text('Title', 'Shown as the first heading and used for the file name.', 'Project proposal'),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'file' => ['title' => 'Word file', 'description' => 'The .docx file: filename, mime_type, size and content_base64. Attach it with {{ nodes.doc.file }}.'],
                'size' => ['title' => 'Size', 'description' => 'The file size in bytes.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $content = $this->text($config, 'content');

        if (trim($content) === '') {
            throw new InvalidArgumentException('There is nothing to put in the document.');
        }

        if (mb_strlen($content) > self::MAX_CHARACTERS) {
            throw new InvalidArgumentException('The content is too long for one document.');
        }

        $title = trim((string) ($config['title'] ?? ''));
        $markdown = $title !== '' ? '# '.str_replace("\n", ' ', $title)."\n\n".$content : $content;

        try {
            $bytes = app(DocumentRenderer::class)->docx($markdown);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('The document could not be made from that content: '.$exception->getMessage());
        }

        $file = FilePayload::make($bytes, (Str::slug($title) ?: 'document').'.docx', DocumentRenderer::FORMATS['docx']);

        return ['file' => $file, 'size' => $file['size']];
    }
}
