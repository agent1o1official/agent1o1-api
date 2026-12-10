<?php

namespace Agent1o1\Toolbox\Nodes\Contracts;

use Agent1o1\Toolbox\Nodes\NodeAwaitsApproval;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * A node that can stop to wait for an approval (by throwing
 * `NodeAwaitsApproval`) and carry on once it is decided.
 */
interface ResumesAfterApproval
{
    /**
     * Carries on from where the step stopped and returns its output.
     *
     * @param  array<string, mixed>  $state  the state the node stopped with
     * @return array<string, mixed>
     *
     * @throws NodeAwaitsApproval when it has to wait again
     */
    public function resume(RunContext $run, array $state): array;
}
