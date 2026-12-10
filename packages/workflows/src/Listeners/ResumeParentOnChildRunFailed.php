<?php

namespace Agent1o1\Workflows\Listeners;

use Agent1o1\Workflows\Events\RunFailed;
use Agent1o1\Workflows\WorkflowRunner;

class ResumeParentOnChildRunFailed
{
    public function __construct(private readonly WorkflowRunner $runner) {}

    public function handle(RunFailed $event): void
    {
        if ($event->run->parent_node_id !== null) {
            $this->runner->resolveSubWorkflow($event->run);
        }
    }
}
