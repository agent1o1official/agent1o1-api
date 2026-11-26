<?php

namespace App\Services\Channels;

use Illuminate\Support\Str;

/**
 * Splits a reply that is longer than one message on a channel may be into
 * several, so a long answer arrives whole rather than cut short. Breaks
 * fall between paragraphs where they can, else lines, else words.
 */
final class ChannelText
{
    /** Most messages one reply becomes; what's left after them is cut. */
    public const int MAX_PARTS = 8;

    /**
     * @return non-empty-list<string>
     */
    public static function parts(string $text, int $max): array
    {
        $rest = trim($text);
        $parts = [];

        while (mb_strlen($rest) > $max && count($parts) < self::MAX_PARTS - 1) {
            $cut = self::breakAt(mb_substr($rest, 0, $max), $max);

            $parts[] = rtrim(mb_substr($rest, 0, $cut));
            $rest = ltrim(mb_substr($rest, $cut));
        }

        $parts[] = Str::limit($rest, $max - 3);

        return $parts;
    }

    /**
     * Where to end a part: the last break in its second half, so no part
     * is left nearly empty for the sake of a tidy break.
     */
    private static function breakAt(string $window, int $max): int
    {
        foreach (["\n\n", "\n", ' '] as $break) {
            $at = mb_strrpos($window, $break);

            if ($at !== false && $at >= intdiv($max, 2)) {
                return $at;
            }
        }

        return $max;
    }
}
