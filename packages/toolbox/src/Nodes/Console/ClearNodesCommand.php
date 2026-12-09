<?php

namespace Agent1o1\Toolbox\Nodes\Console;

use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use Illuminate\Console\Command;

/**
 * Removes the cache file, so nodes are found by scanning again.
 */
class ClearNodesCommand extends Command
{
    protected $signature = 'nodes:clear';

    protected $description = 'Remove the node cache file.';

    public function handle(NodeManifest $manifest): int
    {
        $manifest->clear();

        $this->components->info('Node cache cleared.');

        return self::SUCCESS;
    }
}
