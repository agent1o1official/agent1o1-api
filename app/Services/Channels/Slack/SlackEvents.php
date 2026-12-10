<?php

namespace App\Services\Channels\Slack;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\SlackWorkspace;
use App\Models\Channels\ChannelConversation;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\InboundMessage;
use Illuminate\Database\Eloquent\Model;

/**
 * Which Slack events are for agents, and their `InboundMessage`.
 *
 * - `app_mention` in a channel: always for an agent.
 * - A thread reply in a channel without a mention: only when the thread is
 *   already an agent conversation (a mention also arrives as its own
 *   `app_mention`, so a mentioning `message` is skipped here).
 * - A DM: on an agent's own Slack app, always. On the platform's app,
 *   only when it names an agent (`ask <agent> …`) or continues an agent's
 *   thread: every other DM stays with the assistant.
 */
class SlackEvents
{
    /**
     * `ask <agent> …`, optionally after a mention.
     */
    public const string ASK_PATTERN = '/^\s*ask\s+\S/i';

    /**
     * Whether the event is a person's own message the agents pipeline
     * should handle, rather than the assistant's DM handler or nobody.
     *
     * @param  array<string, mixed>  $event
     */
    public function isForAgents(SlackWorkspace&Model $install, array $event): bool
    {
        if (! $this->isPersonMessage($event)) {
            return false;
        }

        if (($event['type'] ?? null) === 'app_mention') {
            return true;
        }

        if (($event['type'] ?? null) !== 'message') {
            return false;
        }

        $isDirect = ($event['channel_type'] ?? null) === 'im';
        $text = (string) ($event['text'] ?? '');

        if ($isDirect && ($install->directMessagesGoToAgents() || preg_match(self::ASK_PATTERN, $this->withoutMention($install, $text)) === 1)) {
            return true;
        }

        // In a channel, a mention is handled as its `app_mention` event.
        if (! $isDirect && $install->slackBotUserId() !== null && str_contains($text, "<@{$install->slackBotUserId()}>")) {
            return false;
        }

        return isset($event['thread_ts'])
            && ChannelConversation::query()->onConnection($install)->where('thread_key', $this->threadKey($event))->exists();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function toInbound(SlackWorkspace&Model $install, string $eventId, array $event): InboundMessage
    {
        $channel = (string) $event['channel'];
        $threadTs = (string) ($event['thread_ts'] ?? $event['ts']);

        return new InboundMessage(
            channel: Channel::Slack,
            connection: $install,
            eventId: $eventId !== '' ? $eventId : "{$channel}:{$event['ts']}",
            externalUserId: (string) $event['user'],
            place: $channel,
            threadKey: "{$channel}:{$threadTs}",
            messageRef: (string) $event['ts'],
            text: $this->withoutMention($install, (string) ($event['text'] ?? '')),
            context: ['team_id' => $install->slackTeamId(), 'channel' => $channel, 'thread_ts' => $threadTs, 'user_id' => (string) $event['user']],
            isDirect: ($event['channel_type'] ?? null) === 'im' || str_starts_with($channel, 'D'),
            startsThread: ! isset($event['thread_ts']) || $event['thread_ts'] === $event['ts'],
            files: $this->files($event),
        );
    }

    /**
     * Files shared with the message, by their private download URL.
     *
     * @param  array<string, mixed>  $event
     * @return list<ChannelFile>
     */
    private function files(array $event): array
    {
        return collect((array) ($event['files'] ?? []))
            ->filter(fn (mixed $file): bool => is_array($file) && is_string($file['url_private_download'] ?? $file['url_private'] ?? null))
            ->map(fn (array $file): ChannelFile => new ChannelFile(
                (string) ($file['url_private_download'] ?? $file['url_private']),
                (string) ($file['name'] ?? 'file'),
                $file['mimetype'] ?? null,
                isset($file['size']) ? (int) $file['size'] : null,
            ))
            ->values()
            ->all();
    }

    /**
     * A person's own new message: not a bot's (ours included), an edit, a
     * join or any other subtype but a file shared with text.
     *
     * @param  array<string, mixed>  $event
     */
    private function isPersonMessage(array $event): bool
    {
        return ! isset($event['bot_id'])
            && (! isset($event['subtype']) || $event['subtype'] === 'file_share')
            && isset($event['user'], $event['channel'], $event['ts']);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function threadKey(array $event): string
    {
        return $event['channel'].':'.($event['thread_ts'] ?? $event['ts']);
    }

    /**
     * The text with the app's own mention removed, wherever it is.
     */
    private function withoutMention(SlackWorkspace&Model $install, string $text): string
    {
        if ($install->slackBotUserId() !== null) {
            $text = str_replace("<@{$install->slackBotUserId()}>", '', $text);
        }

        return trim(preg_replace('/[ \t]{2,}/u', ' ', $text) ?? $text);
    }
}
