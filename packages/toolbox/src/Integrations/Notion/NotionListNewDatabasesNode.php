<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Databases', 'Lists databases the connection can see that were made lately, newest first.', ActionEffect::Read)]
#[Trigger('Notion: New database', 'Starts the flow when a database is created in what you shared with the connection.', itemsPath: 'databases', pollMinutes: 15, newestFirst: true)]
class NotionListNewDatabasesNode extends AbstractNotionNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'query' => Field::text('Only titles containing', 'Leave empty for every database the connection can see.'),
            'limit' => Field::advanced(Field::integer('Limit', 'The most databases to read (up to 100).', 25, 1, 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['databases' => $this->searchObjects($run, $config, 'database', trim((string) ($config['query'] ?? '')), 'descending', max(1, min(100, (int) ($config['limit'] ?? 25))))];
    }

    /**
     * Databases made in the last day (see NotionListNewPagesNode).
     */
    public function triggerItems(array $output, array $config): array
    {
        return $this->createdSince(array_values(array_filter((array) ($output['databases'] ?? []), 'is_array')), 86400);
    }

    /**
     * Read the widest page, so a burst between two polls isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
