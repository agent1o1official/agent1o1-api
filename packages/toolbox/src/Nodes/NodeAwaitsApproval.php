<?php

namespace Agent1o1\Toolbox\Nodes;

use RuntimeException;

/**
 * Thrown by a step that has to stop until someone outside the run approves
 * something, such as an agent's action. The run keeps `$state` as the
 * step's output and later hands it back to the node's `resume()` (see
 * `Contracts\ResumesAfterApproval`).
 */
class NodeAwaitsApproval extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $state  what the node needs to carry on, kept as the step's output while it waits
     */
    public function __construct(public readonly array $state)
    {
        parent::__construct('The step is waiting for an approval.');
    }
}
