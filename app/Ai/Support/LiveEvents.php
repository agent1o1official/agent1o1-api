<?php

namespace App\Ai\Support;

use Closure;
use Throwable;

/**
 * Sends a turn's live updates (text as it is written, reasoning, tool
 * activity) over Reverb/Pusher, which refuse any event over 10 KB.
 *
 * - `chunks()` splits text so each event fits, measured as it is sent:
 *   JSON-escaped, where a character outside ASCII can take six bytes.
 * - `send()` never lets a refused or failed broadcast fail the turn: the
 *   reply is stored either way, so the person loses at most the live view,
 *   never the answer (and a channel like Telegram never sees the error).
 */
final class LiveEvents
{
    /**
     * Most bytes of JSON-encoded text one event carries, well under the
     * 10 KB limit once the event's other fields and its encoding are added.
     */
    public const int MAX_TEXT_BYTES = 4000;

    /**
     * `$text` in pieces that each encode to at most `MAX_TEXT_BYTES`, in
     * order, never splitting a character.
     *
     * @return list<string>
     */
    public static function chunks(string $text, int $maxBytes = self::MAX_TEXT_BYTES): array
    {
        if ($text === '') {
            return [];
        }

        if (self::size($text) <= $maxBytes) {
            return [$text];
        }

        $chunks = [];
        $current = '';
        $currentBytes = 0;

        foreach (mb_str_split($text) as $character) {
            $bytes = self::size($character);

            if ($current !== '' && $currentBytes + $bytes > $maxBytes) {
                $chunks[] = $current;
                $current = '';
                $currentBytes = 0;
            }

            $current .= $character;
            $currentBytes += $bytes;
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * Runs `$broadcast`, reporting a failure instead of throwing it.
     */
    public static function send(Closure $broadcast): void
    {
        try {
            $broadcast();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * The bytes `$text` takes as a JSON string, without its quotes.
     */
    private static function size(string $text): int
    {
        return strlen((string) json_encode($text, JSON_INVALID_UTF8_SUBSTITUTE)) - 2;
    }
}
