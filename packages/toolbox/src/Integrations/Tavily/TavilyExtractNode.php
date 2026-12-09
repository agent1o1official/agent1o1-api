<?php

namespace Agent1o1\Toolbox\Integrations\Tavily;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Agent1o1\Toolbox\Support\UntrustedContent;
use InvalidArgumentException;

#[Node('Extract Pages', 'Reads the full text of up to ten web pages, including ones a plain fetch cannot, and returns each as clean text.', ActionEffect::Read)]
class TavilyExtractNode extends AbstractTavilyNode
{
    private const int MAX_URLS = 10;

    protected function configFields(): array
    {
        return [
            'urls' => Field::required(Field::list('Pages', 'The web addresses to read (up to '.self::MAX_URLS.'). Use {{templates}} to take them from an earlier step.', 'https://example.com/article')),
            'depth' => Field::advanced(Field::select('Depth', ['basic' => 'Basic', 'advanced' => 'Advanced (tables and embedded content, costs more)'], null, 'basic')),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'pages' => ['title' => 'Pages', 'description' => 'Each page: url and content.'],
                'context' => ['title' => 'Context', 'description' => 'All the pages as one block of text for an AI prompt, marked as outside content so the AI treats it as data.'],
                'failed' => ['title' => 'Failed', 'description' => 'Pages that could not be read, with the reason.'],
                'count' => ['title' => 'Count', 'description' => 'How many pages were read.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $urls = array_values(array_filter($this->strings($config, 'urls'), fn (string $url): bool => preg_match('#^https?://#i', $url) === 1));

        if ($urls === []) {
            throw new InvalidArgumentException('Give at least one full web address starting with http:// or https://.');
        }

        if (count($urls) > self::MAX_URLS) {
            throw new InvalidArgumentException('Read at most '.self::MAX_URLS.' pages at a time.');
        }

        $body = $this->tavilyClient($run, $config)->post('/extract', [
            'urls' => $urls,
            'extract_depth' => ($config['depth'] ?? 'basic') === 'advanced' ? 'advanced' : 'basic',
        ]);

        $pages = array_values(array_filter(array_map(fn (mixed $page): ?array => is_array($page) && filled($page['url'] ?? null) ? ['url' => (string) $page['url'], 'content' => trim((string) ($page['raw_content'] ?? ''))] : null, (array) ($body['results'] ?? []))));

        return [
            'pages' => $pages,
            'context' => $pages === [] ? '' : UntrustedContent::wrap('web_pages', implode("\n\n---\n\n", array_map(fn (array $page): string => "{$page['url']}\n{$page['content']}", $pages))),
            'failed' => array_values(array_filter(array_map(fn (mixed $page): ?array => is_array($page) ? ['url' => (string) ($page['url'] ?? ''), 'error' => (string) ($page['error'] ?? 'Could not be read.')] : null, (array) ($body['failed_results'] ?? [])))),
            'count' => count($pages),
        ];
    }
}
