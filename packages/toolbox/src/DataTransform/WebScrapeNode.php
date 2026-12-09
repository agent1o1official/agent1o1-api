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
use Agent1o1\Toolbox\Web\HtmlDocument;
use Agent1o1\Toolbox\Web\SelectorToXPath;
use Agent1o1\Toolbox\Web\WebFetcher;
use InvalidArgumentException;

/**
 * Reads a public web page and returns the parts a CSS selector picks out:
 * every product name, every link in a list, every headline. For the whole
 * page as clean text, use Page to Markdown.
 */
#[Node('Web Scrape', 'Opens a public web page and returns the parts you pick with a CSS selector, such as every headline, product name or link.', ActionEffect::Read, category: NodeCategory::DataTransform)]
class WebScrapeNode implements DeclaresEffect, DeclaresOutputSchema, HasIcon, NodeContract
{
    use DescribedByAttributes;

    private const int MAX_ITEMS = 500;

    public function __construct(private readonly WebFetcher $fetcher) {}

    public function icon(): string
    {
        return 'globe';
    }

    protected function configFields(): array
    {
        return [
            'url' => Field::required([...Field::text('Page address', 'A public web page. Use {{templates}} to take it from an earlier step.', 'https://example.com/products'), 'format' => 'uri']),
            'selector' => Field::required(Field::text('What to pick', 'A CSS selector: tags, .classes, #ids and [attributes], with a space or > between them. e.g. h2.title, .product > a, a[href^="/blog"].', 'h2.title')),
            'limit' => Field::integer('Most items', null, 100, 1, self::MAX_ITEMS),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'items' => ['title' => 'Items', 'description' => 'Everything the selector matched: text, html, href (a link’s address), src (an image’s address) and attributes.'],
                'texts' => ['title' => 'Texts', 'description' => 'Just the text of each item, as a list.'],
                'count' => ['title' => 'Count', 'description' => 'How many items matched.'],
                'title' => ['title' => 'Page title', 'description' => 'The title of the page.'],
                'status' => ['title' => 'Status', 'description' => 'The HTTP status of the page.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $selector = trim((string) ($config['selector'] ?? ''));

        if ($selector === '') {
            throw new InvalidArgumentException('Say what to pick with a CSS selector.');
        }

        // A selector that cannot work is refused before any page is fetched.
        SelectorToXPath::convert($selector);

        $page = $this->fetcher->page((string) ($config['url'] ?? ''));
        $document = HtmlDocument::parse($page['body'], $page['url']);
        $items = $document->select($selector, max(1, min(self::MAX_ITEMS, (int) ($config['limit'] ?? 100))));

        return [
            'items' => $items,
            'texts' => array_column($items, 'text'),
            'count' => count($items),
            'title' => $document->title(),
            'status' => $page['status'],
        ];
    }
}
