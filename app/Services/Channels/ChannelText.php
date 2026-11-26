<?php

namespace App\Services\Channels;

/**
 * Splits a reply that is longer than one message on a channel may be into
 * several, so a long answer arrives whole rather than cut short. Breaks
 * fall between paragraphs where they can, else lines, else words.
 *
 * Lengths are counted the way the channels count them (UTF-16 code
 * units), not in display width: a Chinese character is one, an emoji two.
 */
final class ChannelText
{
    /** Most messages one reply becomes; what's left after them is cut. */
    public const int MAX_PARTS = 8;

    /**
     * @param  int  $max  the most UTF-16 code units a message holds
     * @return non-empty-list<string>
     */
    public static function parts(string $text, int $max): array
    {
        $rest = trim($text);
        $parts = [];

        while (self::length($rest) > $max && count($parts) < self::MAX_PARTS - 1) {
            $window = self::prefix($rest, $max);
            $cut = self::breakAt($window);

            $parts[] = rtrim(mb_substr($window, 0, $cut));
            $rest = ltrim(mb_substr($rest, $cut));
        }

        $parts[] = self::length($rest) > $max ? rtrim(self::prefix($rest, $max - 3)).'...' : $rest;

        return $parts;
    }

    /**
     * The text cut to at most `$max` code units, ending in `...` when something was
     * left out. `Str::limit()` is no substitute: it counts display width, which
     * cuts a Chinese message to about half of what a channel accepts.
     */
    public static function cap(string $text, int $max): string
    {
        return self::length($text) > $max ? rtrim(self::prefix($text, $max - 3)).'...' : $text;
    }

    /**
     * A text's length in UTF-16 code units, the measure Telegram uses and
     * never less than the characters other channels count.
     */
    private static function length(string $text): int
    {
        return intdiv(strlen(mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')), 2);
    }

    /**
     * The longest start of `$text` that is at most `$max` code units long,
     * never splitting a character.
     */
    private static function prefix(string $text, int $max): string
    {
        $length = 0;
        $characters = 0;

        foreach (mb_str_split($text) as $character) {
            $length += strlen($character) === 4 ? 2 : 1;

            if ($length > $max) {
                break;
            }

            $characters++;
        }

        return mb_substr($text, 0, $characters);
    }

    /**
     * Where to end a part, in characters: the last break in the window's
     * second half, so no part is left nearly empty for a tidy break.
     */
    private static function breakAt(string $window): int
    {
        $length = mb_strlen($window);

        foreach (["\n\n", "\n", ' '] as $break) {
            $at = mb_strrpos($window, $break);

            if ($at !== false && $at >= intdiv($length, 2)) {
                return $at;
            }
        }

        return $length;
    }
}
