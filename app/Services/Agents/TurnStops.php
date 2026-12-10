<?php

namespace App\Services\Agents;

use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Support\Facades\Cache;

/**
 * Asks a running chat turn to stop. The turn's stream checks between chunks
 * (`AgentTurnBroadcaster`) and, once it sees the request, stops reading and
 * closes the turn out as cancelled (`AgentRunner::stopTurn()`).
 */
class TurnStops
{
    /**
     * How long a request waits for the turn to notice it.
     */
    private const int TTL_SECONDS = 900;

    public function request(Run $run): void
    {
        Cache::put($this->key($run->id), true, self::TTL_SECONDS);
    }

    public function requested(string $runId): bool
    {
        return Cache::get($this->key($runId), false) === true;
    }

    public function forget(string $runId): void
    {
        Cache::forget($this->key($runId));
    }

    private function key(string $runId): string
    {
        return "agent-turn:{$runId}:stop";
    }
}
