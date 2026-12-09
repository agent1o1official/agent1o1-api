<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Page', 'Creates a page inside another page, with a title and optional text.', ActionEffect::External)]
class NotionCreatePageNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'parent_page' => Field::required(Field::dynamic('Parent page', 'notion.pages', 'The page to create it in. Pick one, or paste its link or id.')),
            'title' => Field::required(Field::text('Title')),
            'content' => Field::textarea('Content', 'Plain text. Every line becomes a paragraph.'),
            'icon' => Field::advanced(Field::text('Icon', 'An emoji for the page icon.', '📝')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $blocks = $this->blocksFromText((string) ($config['content'] ?? ''), 'paragraph');
        $first = array_slice($blocks, 0, self::APPEND_LIMIT);

        $page = $this->post($run, '/pages', $config, array_filter([
            'parent' => ['page_id' => $this->id($config, 'parent_page', 'The parent page')],
            'properties' => ['title' => ['title' => $this->richText((string) $config['title'])]],
            'children' => $first === [] ? null : $first,
            'icon' => filled($config['icon'] ?? null) ? ['type' => 'emoji', 'emoji' => (string) $config['icon']] : null,
        ], fn (mixed $value): bool => $value !== null));

        // Notion takes 100 blocks when the page is made; the rest go on after it.
        $this->appendInChunks($run, (string) $page['id'], $config, array_slice($blocks, self::APPEND_LIMIT));

        return $this->shapePage($page);
    }
}
