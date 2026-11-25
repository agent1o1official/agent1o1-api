<?php

namespace App\Services\Channels;

/**
 * Idempotency keys for what is posted back to a channel about a turn: one
 * placeholder, one approval card per pause, one final reply. See
 * `ChannelOutbox`.
 */
final class ReplyKeys
{
    public static function placeholder(string $runId): string
    {
        return "run:{$runId}:placeholder";
    }

    /**
     * @param  list<string>  $actionIds
     */
    public static function waiting(string $runId, array $actionIds): string
    {
        sort($actionIds);

        return "run:{$runId}:waiting:".md5(implode(',', $actionIds));
    }

    public static function final(string $runId): string
    {
        return "run:{$runId}:final";
    }
}
