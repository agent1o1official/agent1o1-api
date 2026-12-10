<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\DiscordGuild;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Discord\DiscordInteraction;
use App\Services\Channels\InboundMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * A `/ask` command from Discord, already deferred (Discord shows
 * "thinking…"). In a channel it starts a conversation whose thread the
 * reply opens; in that thread, `/ask` carries the same conversation on.
 */
class HandleDiscordAskJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * An interaction's token lasts 15 minutes; a minute is kept in hand.
     */
    private const int TOKEN_SECONDS = 14 * 60;

    /**
     * @param  array<string, mixed>  $interaction
     */
    public function __construct(public array $interaction)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(ChannelInbox $inbox): void
    {
        $interaction = new DiscordInteraction($this->interaction);
        $guild = DiscordGuild::query()->where('guild_id', $interaction->guildId())->first();

        if ($guild === null) {
            return;
        }

        $question = trim((string) $interaction->option('message'));
        $file = $interaction->attachment('file');
        $agent = trim((string) $interaction->option('agent'));
        $inThread = $interaction->inThread();
        $channelId = $interaction->channelId();

        $inbox->receive(new InboundMessage(
            channel: Channel::Discord,
            connection: $guild,
            eventId: $interaction->id(),
            externalUserId: $interaction->userId(),
            place: $inThread ? (string) $interaction->parentChannelId() : $channelId,
            threadKey: $inThread ? $channelId : "ask:{$interaction->id()}",
            messageRef: $interaction->id(),
            text: $agent !== '' ? "ask {$agent} {$question}" : $question,
            context: [
                'guild_id' => $guild->guild_id,
                'channel_id' => $channelId,
                'thread_id' => $inThread ? $channelId : null,
                'start_thread' => ! $inThread,
                'thread_name' => Str::limit($question, 90),
                'interaction_token' => $interaction->token(),
                'token_expires' => time() + self::TOKEN_SECONDS,
                'original_used' => false,
                'sender_name' => $interaction->userName(),
            ],
            isDirect: false,
            startsThread: ! $inThread,
            files: $file === null ? [] : [new ChannelFile($file['url'], $file['filename'], $file['content_type'], $file['size'])],
        ));
    }
}
