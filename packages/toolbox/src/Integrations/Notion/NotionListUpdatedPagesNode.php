<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Updated Pages', 'Lists the most recently edited pages the connection can see.', ActionEffect::Read)]
#[Trigger('Notion: Page updated', 'Starts the flow when a page is edited in what you shared with the connection.', itemsPath: 'pages', newestFirst: true)]
class NotionListUpdatedPagesNode extends AbstractNotionNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'query' => Field::text('Only titles containing', 'Leave empty for every page the connection can see.'),
            'include_database_items' => Field::boolean('Include database items', 'Also take the items of databases, not only standalone pages.', false),
            'limit' => Field::advanced(Field::integer('Limit', 'The most pages to read (up to 100).', 25, 1, 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $pages = $this->searchObjects($run, $config, 'page', trim((string) ($config['query'] ?? '')), 'descending', max(1, min(100, (int) ($config['limit'] ?? 25))));

        return ['pages' => $pages];
    }

    /**
     * Standalone pages, unless database items are asked for.
     */
    public function triggerItems(array $output, array $config): array
    {
        $pages = array_values(array_filter((array) ($output['pages'] ?? []), 'is_array'));

        if (! ($config['include_database_items'] ?? false)) {
            $pages = array_values(array_filter($pages, fn (array $page): bool => ($page['parent_type'] ?? null) !== 'database_id'));
        }

        return $pages;
    }

    /**
     * An item is named by its id and the time of its last edit: each edit is a new event.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['last_edited_time'] ?? '');
    }

    /**
     * Read the widest page, so a burst between two polls isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
