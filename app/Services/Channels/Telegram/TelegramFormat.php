<?php

namespace App\Services\Channels\Telegram;

/**
 * An agent's Markdown as Telegram HTML (`parse_mode: HTML`), which only
 * needs `<`, `>` and `&` escaped, unlike Telegram's MarkdownV2. Covers what
 * agents write: code blocks and inline code, bold, italic, strikethrough,
 * links, headings, quotes and bullet lists. Everything else is shown as
 * written.
 *
 * Text is escaped before any tag is added, so nothing the agent (or a
 * person quoted by it) writes becomes markup. Telegram refuses tags that
 * overlap (`***both***` can produce them); the adapter then sends the text
 * plain instead (`TelegramAdapter`).
 */
class TelegramFormat
{
    public static function html(string $markdown): string
    {
        $kept = [];
        $keep = function (string $html) use (&$kept): string {
            $kept[] = $html;

            return "\u{0}".(count($kept) - 1)."\u{0}";
        };

        $text = str_replace("\u{0}", '', $markdown);

        $text = (string) preg_replace_callback('/```([\w+#.-]*)[^\S\n]*\n?(.*?)(?:```|$)/s', function (array $match) use ($keep): string {
            $code = self::escape(rtrim($match[2], "\n"));
            $language = $match[1] === '' ? '' : ' class="language-'.self::escape($match[1]).'"';

            return $keep("<pre><code{$language}>{$code}</code></pre>");
        }, $text);

        $text = (string) preg_replace_callback('/`([^`\n]+)`/', fn (array $match): string => $keep('<code>'.self::escape($match[1]).'</code>'), $text);

        $text = self::escape($text);

        $text = (string) preg_replace_callback('/\[([^\]\n]+)\]\((https?:\/\/[^)\s]+)\)/', fn (array $match): string => $keep('<a href="'.str_replace('"', '&quot;', $match[2]).'">').$match[1].$keep('</a>'), $text);

        $text = (string) preg_replace('/^#{1,6}[ \t]+(.+?)[ \t#]*$/m', '<b>$1</b>', $text);
        $text = (string) preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<b>$1</b>', $text);
        $text = (string) preg_replace('/(?<![\w_])__(?=\S)(.+?)(?<=\S)__(?![\w_])/s', '<b>$1</b>', $text);
        $text = (string) preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/s', '<s>$1</s>', $text);
        $text = (string) preg_replace('/^([ \t]*)[*-][ \t]+/m', '$1• ', $text);
        $text = (string) preg_replace('/(?<![\w*])\*(?=[^\s*])([^*\n]+?)(?<=\S)\*(?![\w*])/', '<i>$1</i>', $text);
        $text = (string) preg_replace('/(?<![\w_])_(?=[^\s_])([^_\n]+?)(?<=\S)_(?![\w_])/', '<i>$1</i>', $text);
        $text = (string) preg_replace_callback('/(?:^&gt;[ \t]?.*(?:\n|$))+/m', function (array $match): string {
            $quoted = preg_replace('/^&gt;[ \t]?/m', '', rtrim($match[0], "\n"));
            $ending = str_ends_with($match[0], "\n") ? "\n" : '';

            return "<blockquote>{$quoted}</blockquote>{$ending}";
        }, $text);

        return (string) preg_replace_callback("/\u{0}(\d+)\u{0}/", fn (array $match): string => $kept[(int) $match[1]], $text);
    }

    public static function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
