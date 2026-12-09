<?php

namespace Agent1o1\Toolbox\Nodes\Console;

use Agent1o1\Toolbox\Nodes\Lock\DescribesNodes;
use Agent1o1\Toolbox\Nodes\Lock\NodeLock;
use Illuminate\Console\Command;

/**
 * Rewrites the lock file from the nodes the app has now.
 *
 * Refuses to drop a locked type unless it is named with --remove, because
 * saved workflows may still use it.
 */
class LockNodesCommand extends Command
{
    protected $signature = 'nodes:lock {--remove=* : A locked type that may be removed on purpose}';

    protected $description = 'Write the node lock file from the nodes the app has now.';

    public function handle(DescribesNodes $nodes, NodeLock $lock): int
    {
        $current = $lock->entriesFor($nodes->describeNodes());
        $diff = $lock->diff($lock->read(), $current);
        $blocked = array_values(array_diff($diff->missing, (array) $this->option('remove')));

        if ($blocked !== []) {
            $this->components->error('These locked types are gone. Saved workflows may use them: restore them, or name each with --remove.');
            $this->components->bulletList($blocked);

            return self::FAILURE;
        }

        $lock->write($current);

        $this->components->info(sprintf(
            'Locked %d node(s): %d added, %d changed, %d moved, %d removed.',
            count($current),
            count($diff->added),
            count($diff->changed),
            count($diff->moved),
            count($diff->missing),
        ));

        return self::SUCCESS;
    }
}
