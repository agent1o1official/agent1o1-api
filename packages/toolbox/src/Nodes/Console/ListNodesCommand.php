<?php

namespace Agent1o1\Toolbox\Nodes\Console;

use Agent1o1\Toolbox\Nodes\Lock\DescribesNodes;
use Illuminate\Console\Command;

/**
 * Shows every node the app can run.
 */
class ListNodesCommand extends Command
{
    protected $signature = 'nodes:list {--filter= : Only types containing this text}';

    protected $description = 'List every node type with its name and class.';

    public function handle(DescribesNodes $nodes): int
    {
        $filter = (string) $this->option('filter');

        $rows = collect($nodes->describeNodes())
            ->filter(fn (array $node, string $type): bool => $filter === '' || str_contains($type, $filter))
            ->sortKeys()
            ->map(fn (array $node, string $type): array => [$type, $node['name'], $node['source']])
            ->values()
            ->all();

        $this->table(['Type', 'Name', 'Class'], $rows);

        return self::SUCCESS;
    }
}
