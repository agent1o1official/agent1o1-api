<?php

namespace Agent1o1\NodeKit\Console;

use Agent1o1\NodeKit\Discovery\NodeManifest;
use Illuminate\Console\Command;

/**
 * Scans for nodes and writes the cache file, so requests never scan.
 */
class CacheNodesCommand extends Command
{
    protected $signature = 'nodes:cache';

    protected $description = 'Find every node and write the node cache file.';

    public function handle(NodeManifest $manifest): int
    {
        $count = count($manifest->cache());

        $this->components->info("Cached {$count} node(s).");

        return self::SUCCESS;
    }
}
