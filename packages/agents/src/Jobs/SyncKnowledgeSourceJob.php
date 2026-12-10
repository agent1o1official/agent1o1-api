<?php

namespace Agent1o1\Agents\Jobs;

use Agent1o1\Agents\Knowledge\KnowledgeSync;
use Agent1o1\Agents\Models\KnowledgeSource;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Syncs one knowledge source. One at a time per source.
 */
class SyncKnowledgeSourceJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 900;

    public function __construct(public KnowledgeSource $source)
    {
        $this->onConnection(config('agents.connections.background'));
        $this->onQueue(config('agents.queues.background'));
    }

    public function uniqueId(): string
    {
        return $this->source->id;
    }

    public function handle(KnowledgeSync $sync): void
    {
        $sync->sync($this->source);
    }
}
