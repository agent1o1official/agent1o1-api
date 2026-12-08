<?php

namespace App\Services\Channels\Slack;

use App\Contracts\Channels\SlackWorkspace;
use Illuminate\Support\Facades\Cache;

/**
 * Agent replies Slack shows as they are written (`chat.startStream`),
 * instead of a placeholder edited every few seconds.
 *
 * The turn still posts its "working on it" placeholder first. The first
 * part of the answer starts a stream in the same thread and the
 * placeholder is deleted; each later part appends what is new, and the
 * finished reply ends the stream. Which stream belongs to which
 * placeholder is kept here, by the placeholder's `ts`, so the rest of the
 * channel code keeps addressing the placeholder.
 *
 * Anything that can't stream (streaming switched off, no thread, a
 * channel message whose asker is unknown, Slack refusing) falls back to
 * editing the placeholder, as before.
 */
class SlackStreams
{
    private const int TTL_SECONDS = 60 * 60 * 24;

    /**
     * The longest end of a reply sent with `chat.stopStream`; a longer one
     * replaces the streamed message with `chat.update` instead.
     */
    private const int MAX_FINAL_APPEND = 8_000;

    public function __construct(private readonly SlackApi $slack) {}

    public function enabled(): bool
    {
        return (bool) config('channels.slack.native_streaming', true) && (bool) config('channels.streaming.enabled');
    }

    /**
     * The stream started for the placeholder, if any.
     *
     * @return array{ts: string, sent: string}|null
     */
    public function for(SlackWorkspace $install, string $channel, string $placeholderTs): ?array
    {
        $state = Cache::get($this->key($install, $channel, $placeholderTs));

        return is_array($state) && isset($state['ts']) ? $state : null;
    }

    /**
     * Shows the answer so far: starts the stream (deleting the placeholder)
     * or appends what's new. False when the placeholder should be edited
     * instead.
     *
     * @param  array<string, mixed>  $context  the conversation's (`channel`, `thread_ts`, `team_id`, `user_id`)
     */
    public function show(SlackWorkspace $install, array $context, string $placeholderTs, string $textSoFar): bool
    {
        $channel = (string) ($context['channel'] ?? '');
        $key = $this->key($install, $channel, $placeholderTs);
        $state = Cache::get($key);

        if (! $this->enabled() || trim($textSoFar) === '' || ($state['failed'] ?? false)) {
            return false;
        }

        if (is_array($state) && isset($state['ts'])) {
            if (str_starts_with($textSoFar, $state['sent']) && strlen($textSoFar) > strlen($state['sent'])) {
                $this->slack->appendStream($install, $channel, $state['ts'], substr($textSoFar, strlen($state['sent'])));
                Cache::put($key, [...$state, 'sent' => $textSoFar], self::TTL_SECONDS);
            }

            return true;
        }

        $recipient = $this->recipient($channel, $context);

        if (! filled($context['thread_ts'] ?? null) || $recipient === false) {
            return false;
        }

        try {
            $ts = $this->slack->startStream($install, $channel, (string) $context['thread_ts'], $textSoFar, $recipient);
        } catch (SlackApiException $e) {
            if ($e->isRateLimited()) {
                throw $e;
            }

            report($e);
            Cache::put($key, ['failed' => true], self::TTL_SECONDS);

            return false;
        }

        Cache::put($key, ['ts' => $ts, 'sent' => $textSoFar], self::TTL_SECONDS);
        $this->slack->deleteMessage($install, $channel, $placeholderTs);

        return true;
    }

    /**
     * What the finished reply adds to the streamed text, or null when it
     * doesn't carry on from it (or adds too much to append).
     *
     * @param  array{ts: string, sent: string}  $stream
     */
    public static function rest(array $stream, string $markdown): ?string
    {
        $rest = str_starts_with($markdown, $stream['sent']) ? substr($markdown, strlen($stream['sent'])) : null;

        return $rest !== null && strlen($rest) <= self::MAX_FINAL_APPEND ? $rest : null;
    }

    /**
     * Ends the stream: adding `$rest` and `$blocks` (the buttons) under the
     * streamed text, or, with no `$rest`, replacing the streamed message
     * whole with `$text` and `$allBlocks`.
     *
     * @param  array{ts: string, sent: string}  $stream
     * @param  list<array<string, mixed>>  $blocks
     * @param  list<array<string, mixed>>  $allBlocks
     */
    public function finish(SlackWorkspace $install, string $channel, string $placeholderTs, array $stream, ?string $rest, array $blocks, string $text, array $allBlocks): void
    {
        if ($rest !== null) {
            $this->slack->stopStream($install, $channel, $stream['ts'], $rest, $blocks);
        } else {
            $this->slack->stopStream($install, $channel, $stream['ts']);
            $this->slack->updateMessage($install, $channel, $stream['ts'], $text, $allBlocks);
        }

        Cache::forget($this->key($install, $channel, $placeholderTs));
    }

    /**
     * No recipient in a DM; the asker in a channel, which Slack requires.
     * False when a channel message's asker isn't known.
     *
     * @param  array<string, mixed>  $context
     * @return array{user_id: string, team_id: string}|false|null
     */
    private function recipient(string $channel, array $context): array|false|null
    {
        if (str_starts_with($channel, 'D')) {
            return null;
        }

        if (! filled($context['user_id'] ?? null) || ! filled($context['team_id'] ?? null)) {
            return false;
        }

        return ['user_id' => (string) $context['user_id'], 'team_id' => (string) $context['team_id']];
    }

    private function key(SlackWorkspace $install, string $channel, string $placeholderTs): string
    {
        return "slack-stream:{$install->slackTeamId()}:{$install->slackBotUserId()}:{$channel}:{$placeholderTs}";
    }
}
