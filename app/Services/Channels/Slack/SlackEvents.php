<?php

namespace App\Services\Channels\Slack;

use App\Enums\Channels\Channel;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelConversation;
use App\Services\Channels\InboundMessage;

/**
 * Which Slack events are for agents, and their `InboundMessage`.
 *
 * - `app_mention` in a channel: always for an agent.
 * - A thread reply in a channel without a mention: only when the thread is
 *   already an agent conversation (a mention also arrives as its own
 *   `app_mention`, so a mentioning `message` is skipped here).
 * - A DM: only when it names an agent (`ask <agent> …`) or continues an
 *   agent's thread. Every other DM stays with the assistant.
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
    public function isForAgents(AssistantSlackInstall $install, array $event): bool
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

        if ($isDirect && preg_match(self::ASK_PATTERN, $this->withoutMention($install, $text)) === 1) {
            return true;
        }

        // In a channel, a mention is handled as its `app_mention` event.
        if (! $isDirect && $install->bot_user_id !== null && str_contains($text, "<@{$install->bot_user_id}>")) {
            return false;
        }

        return isset($event['thread_ts'])
            && ChannelConversation::query()->onConnection($install)->where('thread_key', $this->threadKey($event))->exists();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function toInbound(AssistantSlackInstall $install, string $eventId, array $event): InboundMessage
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
            context: ['team_id' => $install->slack_team_id, 'channel' => $channel, 'thread_ts' => $threadTs],
            isDirect: ($event['channel_type'] ?? null) === 'im' || str_starts_with($channel, 'D'),
            startsThread: ! isset($event['thread_ts']) || $event['thread_ts'] === $event['ts'],
        );
    }

    /**
     * A person's own new message: not a bot's (ours included), an edit, a
     * join or any other subtype.
     *
     * @param  array<string, mixed>  $event
     */
    private function isPersonMessage(array $event): bool
    {
        return ! isset($event['bot_id'])
            && ! isset($event['subtype'])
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
    private function withoutMention(AssistantSlackInstall $install, string $text): string
    {
        if ($install->bot_user_id !== null) {
            $text = str_replace("<@{$install->bot_user_id}>", '', $text);
        }

        return trim(preg_replace('/[ \t]{2,}/u', ' ', $text) ?? $text);
    }
}
