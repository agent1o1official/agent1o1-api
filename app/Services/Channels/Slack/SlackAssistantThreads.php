<?php

namespace App\Services\Channels\Slack;

use App\Contracts\Channels\SlackWorkspace;
use App\Models\Channels\SlackAppConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Chats with the app in Slack's Agents panel ("Agents & AI Apps"), on the
 * platform's Slack app or an agent's own. Slack opens each chat as a DM
 * thread and says so with `assistant_thread_started`; the messages in it
 * then arrive as ordinary DMs, answered as before. This adds what the panel
 * shows: suggested prompts on a new chat, a "thinking" status while the
 * answer is on its way, and a title for the chat's history.
 *
 * Slack doesn't mark the messages themselves as panel messages, so the
 * threads it opened are remembered here. Every panel call is best effort:
 * an install without `assistant:write`, or a thread Slack no longer knows,
 * just doesn't get the extras.
 */
class SlackAssistantThreads
{
    public const string STARTED = 'assistant_thread_started';

    public const string CONTEXT_CHANGED = 'assistant_thread_context_changed';

    public const string THINKING_STATUS = 'is thinking…';

    private const int TITLE_LENGTH = 60;

    private const int TTL_SECONDS = 60 * 60 * 24 * 30;

    public function __construct(private readonly SlackApi $slack) {}

    /**
     * Whether the event is Slack opening a panel chat, or the person moving
     * to another channel while it is open.
     *
     * @param  array<string, mixed>  $event
     */
    public static function isThreadEvent(array $event): bool
    {
        return in_array($event['type'] ?? null, [self::STARTED, self::CONTEXT_CHANGED], true)
            && isset($event['assistant_thread']['channel_id'], $event['assistant_thread']['thread_ts']);
    }

    /**
     * Remembers the chat, and offers the suggested prompts when it is new.
     * A context change is a chat Slack already opened, possibly before
     * this app remembered it.
     *
     * @param  array<string, mixed>  $event  an event `isThreadEvent()` accepts
     */
    public function handle(SlackWorkspace $install, array $event): void
    {
        $thread = $event['assistant_thread'];
        $channel = (string) $thread['channel_id'];
        $threadTs = (string) $thread['thread_ts'];

        Cache::put($this->key($install, $channel, $threadTs), true, self::TTL_SECONDS);

        if ($event['type'] !== self::STARTED) {
            return;
        }

        try {
            $this->slack->setAssistantSuggestedPrompts($install, $channel, $threadTs, $this->prompts($install));
        } catch (SlackApiException $e) {
            report($e);
        }
    }

    public function isPanelThread(SlackWorkspace $install, string $channel, string $threadTs): bool
    {
        return Cache::has($this->key($install, $channel, $threadTs));
    }

    /**
     * Shows "is thinking…" in a panel chat, and names the chat after its
     * first message. False when the thread isn't a panel chat or Slack
     * refused, so the caller can acknowledge the message its usual way.
     */
    public function showThinking(SlackWorkspace $install, string $channel, string $threadTs, string $text): bool
    {
        if (! $this->isPanelThread($install, $channel, $threadTs)) {
            return false;
        }

        try {
            $this->slack->setAssistantStatus($install, $channel, $threadTs, self::THINKING_STATUS);
        } catch (SlackApiException $e) {
            report($e);

            return false;
        }

        $title = Str::limit(trim(preg_replace('/\s+/u', ' ', $text) ?? $text), self::TITLE_LENGTH);

        if ($title !== '' && Cache::add($this->key($install, $channel, $threadTs).':titled', true, self::TTL_SECONDS)) {
            try {
                $this->slack->setAssistantTitle($install, $channel, $threadTs, $title);
            } catch (SlackApiException $e) {
                report($e);
            }
        }

        return true;
    }

    /**
     * An agent's own app offers to say what the agent does; the platform's
     * app offers the assistant's prompts from config.
     *
     * @return list<array{title: string, message: string}>
     */
    private function prompts(SlackWorkspace $install): array
    {
        if ($install instanceof SlackAppConnection) {
            return [
                ['title' => 'What can you do?', 'message' => 'What can you help me with?'],
            ];
        }

        return array_values((array) config('assistant.channels.slack.suggested_prompts', []));
    }

    private function key(SlackWorkspace $install, string $channel, string $threadTs): string
    {
        return "slack-assistant-thread:{$install->slackTeamId()}:{$install->slackBotUserId()}:{$channel}:{$threadTs}";
    }
}
