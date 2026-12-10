<?php

namespace Agent1o1\Workflows\Events;

use Agent1o1\Workflows\Models\Workflow;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A workflow version is going live. Dispatched inside the publish
 * transaction: a listener that throws stops the publish.
 */
class PublishingVersion
{
    use Dispatchable;

    /**
     * @param  array<int, array<string, mixed>>  $nodes  the nodes going live
     * @param  array<int, array<string, mixed>>  $previousNodes  the nodes that were live until now
     */
    public function __construct(
        public readonly Workflow $workflow,
        public readonly array $nodes,
        public readonly ?Authenticatable $publisher,
        public readonly array $previousNodes,
    ) {}
}
