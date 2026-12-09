<?php

namespace App\Jobs\Channels;

use Agent1o1\Toolbox\Runs\RunStatus;
use App\Enums\Queue;
use App\Models\Channels\ChannelConversation;
use App\Models\Runs\Run;
use App\Services\Channels\ChannelOutbox;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ReplyKeys;
use App\Services\Channels\ReplyStreams;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * Shows a channel turn's reply so far in its placeholder (`ReplyStreams`).
 * Skipped once the turn has finished, or while the final reply is landing:
 * that reply replaces the placeholder whole.
 */
class StreamChannelReplyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public string $runId)
    {
        $this->onQueue(Queue::ChannelsOutbound->value);
    }

    public function handle(ReplyStreams $streams, ChannelOutbox $outbox): void
    {
        $text = trim($streams->take($this->runId));

        if ($text === '') {
            return;
        }

        $streams->whileReplying($this->runId, function () use ($streams, $outbox, $text): void {
            $run = Run::query()->find($this->runId);
            $conversationId = $run === null || $run->status !== RunStatus::Running ? null : $streams->conversationId($run);
            $conversation = $conversationId === null ? null : ChannelConversation::query()->with('connection')->find($conversationId);

            if ($conversation === null) {
                return;
            }

            $preview = Str::limit($text, (int) config('channels.streaming.max_preview_chars'), '');

            $outbox->revise($conversation, ReplyKeys::placeholder($this->runId), ChannelReply::partial($preview));
        }, wait: false);
    }
}
