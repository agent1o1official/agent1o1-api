<?php

namespace App\Services\Channels\Slack;

use App\Contracts\Channels\SlackWorkspace;
use App\Services\Channels\ChannelReply;
use Illuminate\Support\Str;

/**
 * Long agent answers (reports, plans) as a Slack canvas: the whole answer
 * goes into a canvas the conversation's channel (or, in a DM, the person)
 * can read, and the message keeps its opening and a link to the rest.
 *
 * Only plain answers: one with buttons stays a message. Canvases need a
 * paid Slack plan and `canvases:write`; when Slack refuses, the answer is
 * posted as a message, as before.
 */
class SlackCanvases
{
    private const int SUMMARY_CHARS = 600;

    private const int TITLE_CHARS = 80;

    public function __construct(private readonly SlackApi $slack) {}

    /**
     * Whether the finished reply is long and plain enough for a canvas.
     */
    public function wants(ChannelReply $reply): bool
    {
        $threshold = (int) config('channels.slack.canvas_min_chars', 4000);

        return $threshold > 0
            && ! $reply->partial
            && ($reply->approvals === null || $reply->approvals->isEmpty())
            && $reply->question === null
            && $reply->choices === []
            && mb_strlen($reply->text) >= $threshold;
    }

    /**
     * Puts the reply in a canvas and returns the canvas's link, or null
     * when Slack refused (the reply is then posted whole).
     *
     * @param  array<string, mixed>  $context  the conversation's (`channel`, `user_id`)
     */
    public function publish(SlackWorkspace $install, array $context, ChannelReply $reply, string $title): ?string
    {
        $channel = (string) ($context['channel'] ?? '');

        try {
            $canvasId = $this->slack->createCanvas($install, Str::limit($title, self::TITLE_CHARS), $reply->text);

            if (! str_starts_with($channel, 'D')) {
                $this->slack->shareCanvasWithChannel($install, $canvasId, $channel);
            } elseif (filled($context['user_id'] ?? null)) {
                $this->slack->shareCanvasWithUser($install, $canvasId, (string) $context['user_id']);
            }

            return $this->slack->filePermalink($install, $canvasId);
        } catch (SlackApiException $e) {
            if ($e->isRateLimited()) {
                throw $e;
            }

            report($e);

            return null;
        }
    }

    /**
     * The message that goes with the canvas: the answer's opening
     * paragraphs and the link.
     */
    public function summary(ChannelReply $reply, string $link): ChannelReply
    {
        return ChannelReply::text($this->opening($reply->text)."\n\n…\n\n".$this->linkLine($link), $reply->footer);
    }

    /**
     * The line that ends a streamed answer whose whole text went to a canvas.
     */
    public function linkLine(string $link): string
    {
        return "[Read the full answer in the canvas]({$link})";
    }

    private function opening(string $text): string
    {
        $opening = '';

        foreach (preg_split('/\n{2,}/', trim($text)) ?: [] as $paragraph) {
            if ($opening !== '' && mb_strlen($opening.$paragraph) > self::SUMMARY_CHARS) {
                break;
            }

            $opening .= ($opening === '' ? '' : "\n\n").$paragraph;
        }

        return Str::limit($opening, self::SUMMARY_CHARS * 2);
    }
}
