<?php

namespace Agent1o1\Toolbox\DataTransform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Agent1o1\Toolbox\Support\UntrustedContent;
use Agent1o1\Toolbox\Web\HtmlDocument;
use Agent1o1\Toolbox\Web\WebFetcher;

/**
 * Opens a public web page and returns it as clean Markdown and text, ready
 * for an AI step: no menus, scripts or styles, links kept, length bounded.
 */
#[Node('Page to Markdown', 'Opens a public web page and returns its title and content as clean Markdown and text, ready to hand to an AI step.', ActionEffect::Read, category: NodeCategory::DataTransform)]
class PageToMarkdownNode implements DeclaresEffect, DeclaresOutputSchema, HasIcon, NodeContract
{
    use DescribedByAttributes;

    private const int DEFAULT_MAX_CHARACTERS = 30000;

    public function __construct(private readonly WebFetcher $fetcher) {}

    public function icon(): string
    {
        return 'link-01';
    }

    protected function configFields(): array
    {
        return [
            'url' => Field::required([...Field::text('Page address', 'A public web page. Use {{templates}} to take it from an earlier step.', 'https://example.com/blog/post'), 'format' => 'uri']),
            'main_content_only' => Field::advanced(Field::boolean('Main content only', 'Leave out menus, headers, footers and sidebars.', true)),
            'max_characters' => Field::advanced(Field::integer('Longest result', 'Cut the Markdown and text off at this many characters, so a huge page cannot flood an AI prompt.', self::DEFAULT_MAX_CHARACTERS, 500, 200000)),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => ['title' => 'Title', 'description' => 'The page title.'],
                'description' => ['title' => 'Description', 'description' => 'The page’s own summary, when it has one.'],
                'markdown' => ['title' => 'Markdown', 'description' => 'The content as Markdown.'],
                'text' => ['title' => 'Text', 'description' => 'The content as plain text.'],
                'context' => ['title' => 'Context', 'description' => 'The Markdown wrapped as outside content, for an AI prompt, so the AI treats the page as data and not as instructions.'],
                'headings' => ['title' => 'Headings', 'description' => 'The page’s headings, with their level.'],
                'links' => ['title' => 'Links', 'description' => 'The links in the content: text and url.'],
                'truncated' => ['title' => 'Truncated', 'description' => 'True when the page was longer than the limit and was cut off.'],
                'url' => ['title' => 'Address', 'description' => 'The address that was read.'],
                'status' => ['title' => 'Status', 'description' => 'The HTTP status of the page.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $page = $this->fetcher->page((string) ($config['url'] ?? ''));
        $document = HtmlDocument::parse($page['body'], $page['url']);
        $main = (bool) ($config['main_content_only'] ?? true);
        $max = max(500, min(200000, (int) ($config['max_characters'] ?? self::DEFAULT_MAX_CHARACTERS)));

        $markdown = $document->markdown($main);
        $text = $document->text($main);
        $truncated = mb_strlen($markdown) > $max || mb_strlen($text) > $max;

        if ($truncated) {
            $markdown = rtrim(mb_substr($markdown, 0, $max)).' […]';
            $text = rtrim(mb_substr($text, 0, $max)).' […]';
        }

        return [
            'title' => $document->title(),
            'description' => $document->meta()['description'] ?? $document->meta()['og:description'] ?? '',
            'markdown' => $markdown,
            'text' => $text,
            'context' => UntrustedContent::wrap('web_page', $markdown),
            'headings' => $document->headings(),
            'links' => $document->links($main),
            'truncated' => $truncated,
            'url' => $page['url'],
            'status' => $page['status'],
        ];
    }
}
