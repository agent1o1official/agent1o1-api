<?php

namespace Agent1o1\Toolbox\Nodes\Console;

use Agent1o1\Toolbox\Nodes\Lock\DescribesNodes;
use Agent1o1\Toolbox\Nodes\Lock\NodeLock;
use Illuminate\Console\Command;

/**
 * Fails when the nodes the app has now differ in any way from the lock file.
 */
class CheckNodesCommand extends Command
{
    protected $signature = 'nodes:check';

    protected $description = 'Check that every node still matches the node lock file.';

    public function handle(DescribesNodes $nodes, NodeLock $lock): int
    {
        if (! $lock->exists()) {
            $this->components->error('There is no node lock file. Run `php artisan nodes:lock` to create it.');

            return self::FAILURE;
        }

        $diff = $lock->diff($lock->read(), $lock->entriesFor($nodes->describeNodes()));

        if ($diff->isClean()) {
            $this->components->info('Every node matches the lock file.');

            return self::SUCCESS;
        }

        $problems = [
            'Locked types that are gone' => $diff->missing,
            'Types that are not locked yet' => $diff->added,
            'Types whose name, form or behaviour changed' => $diff->changed,
            'Types now served by another class' => $diff->moved,
        ];

        foreach (array_filter($problems) as $title => $types) {
            $this->components->error($title.':');
            $this->components->bulletList($types);
        }

        $this->line('If every change is intended, run `php artisan nodes:lock` and commit the lock file.');

        return self::FAILURE;
    }
}
