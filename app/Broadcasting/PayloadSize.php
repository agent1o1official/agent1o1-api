<?php

namespace App\Broadcasting;

/**
 * The one place the broadcast size limit is enforced.
 *
 * Reverb (like Pusher, whose protocol it speaks) refuses an HTTP publish over
 * 10 KB (`reverb.servers.reverb.max_request_size`). That body carries the
 * event name, its channels and the payload JSON-encoded a second time as a
 * string, so quotes and backslashes count twice. A payload is therefore kept
 * to `MAX_EVENT_BYTES`, comfortably under the limit once wrapped.
 *
 * Every size here is measured the way it is sent: JSON-encoded, where one
 * character outside ASCII can take six bytes (`\uXXXX`) and an emoji twelve.
 */
final class PayloadSize
{
    /**
     * Most bytes a whole JSON-encoded payload may take.
     */
    public const int MAX_EVENT_BYTES = 8000;

    /**
     * Most bytes of JSON-encoded text one streamed chunk carries, leaving
     * room for the event's other fields.
     */
    public const int MAX_TEXT_BYTES = 4000;

    /**
     * Marks a string that was cut to fit.
     */
    public const string ELLIPSIS = '…';

    /**
     * `$text` in pieces that each encode to at most `$maxBytes`, in order,
     * never splitting a character. Joined, they give back `$text` exactly.
     *
     * @return list<string>
     */
    public static function chunks(string $text, int $maxBytes = self::MAX_TEXT_BYTES): array
    {
        if ($text === '') {
            return [];
        }

        if (self::of($text) <= $maxBytes) {
            return [$text];
        }

        $chunks = [];
        $current = '';
        $currentBytes = 0;

        foreach (mb_str_split($text) as $character) {
            $bytes = self::of($character);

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
     * `$text` cut, if it must be, so it encodes to at most `$maxBytes`
     * (ellipsis included), never splitting a character.
     */
    public static function limit(string $text, int $maxBytes): string
    {
        if (self::of($text) <= $maxBytes) {
            return $text;
        }

        $room = max(0, $maxBytes - self::of(self::ELLIPSIS));

        return (self::chunks($text, max(1, $room))[0] ?? '').self::ELLIPSIS;
    }

    /**
     * `$payload` shrunk, if it must be, to encode to at most `$maxBytes`: the
     * longest string anywhere in it is halved until the whole fits. A
     * payload is shaped by its event to fit already; this is the safety net
     * that keeps an unexpectedly long value (a provider's error text, a tool's
     * output) from getting the whole event refused.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function fit(array $payload, int $maxBytes = self::MAX_EVENT_BYTES): array
    {
        for ($attempt = 0; $attempt < 64 && self::ofPayload($payload) > $maxBytes; $attempt++) {
            $longest = self::longestString($payload);

            if ($longest === null || $longest['bytes'] <= self::of(self::ELLIPSIS) + 1) {
                break;
            }

            $value = &$payload;

            foreach ($longest['path'] as $key) {
                $value = &$value[$key];
            }

            $value = self::limit((string) $value, intdiv($longest['bytes'], 2));

            unset($value);
        }

        return $payload;
    }

    /**
     * The bytes `$text` takes as a JSON string, without its quotes.
     */
    public static function of(string $text): int
    {
        return strlen((string) json_encode($text, JSON_INVALID_UTF8_SUBSTITUTE)) - 2;
    }

    /**
     * The bytes `$payload` takes JSON-encoded.
     *
     * @param  array<array-key, mixed>  $payload
     */
    public static function ofPayload(array $payload): int
    {
        return strlen((string) json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /**
     * The key path and encoded size of the longest string in `$values`.
     * A path, not a dotted key: payload keys (a tool's arguments, say) may
     * themselves contain dots.
     *
     * @param  array<array-key, mixed>  $values
     * @param  list<array-key>  $prefix
     * @return array{path: list<array-key>, bytes: int}|null
     */
    private static function longestString(array $values, array $prefix = []): ?array
    {
        $longest = null;

        foreach ($values as $key => $value) {
            $path = [...$prefix, $key];

            $candidate = match (true) {
                is_string($value) => ['path' => $path, 'bytes' => self::of($value)],
                is_array($value) => self::longestString($value, $path),
                default => null,
            };

            if ($candidate !== null && ($longest === null || $candidate['bytes'] > $longest['bytes'])) {
                $longest = $candidate;
            }
        }

        return $longest;
    }
}
