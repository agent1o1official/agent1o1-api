<?php

namespace Agent1o1\Toolbox\Nodes\Lock;

/**
 * How the nodes the app has now differ from the lock.
 */
final readonly class NodeLockDiff
{
    /**
     * @param  list<string>  $missing  locked types the app no longer has
     * @param  list<string>  $added  types the lock doesn't have yet
     * @param  list<string>  $changed  types whose description changed
     * @param  list<string>  $moved  types now served by another class
     */
    public function __construct(
        public array $missing,
        public array $added,
        public array $changed,
        public array $moved,
    ) {}

    public function isClean(): bool
    {
        return $this->missing === [] && $this->added === [] && $this->changed === [] && $this->moved === [];
    }
}
