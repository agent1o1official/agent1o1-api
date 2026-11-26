<?php

namespace App\Services\Channels\Slack;

/**
 * Markdown → Slack mrkdwn for the common cases: **bold**, [text](url),
 * and # headings. Shared by the assistant's and the agents' Slack replies.
 */
class SlackMarkdown
{
    public static function convert(string $text): string
    {
        $text = preg_replace('/\*\*(.+?)\*\*/s', '*$1*', $text) ?? $text;
        $text = preg_replace('/\[([^\]]+)\]\((https?:[^)\s]+)\)/', '<$2|$1>', $text) ?? $text;

        return preg_replace('/^#{1,6}\s*(.+)$/m', '*$1*', $text) ?? $text;
    }

    /**
     * Slack text with its control characters escaped, for text we did not
     * write (an agent's name, a person's message quoted back).
     */
    public static function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }
}
