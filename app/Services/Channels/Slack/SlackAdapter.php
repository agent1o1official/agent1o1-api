<?php

namespace App\Services\Channels\Slack;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Contracts\Channels\SlackWorkspace;
use App\Models\Channels\ChannelConversation;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Agents on Slack, through the platform's Slack app: replies go into the
 * message's thread as mrkdwn, approvals and question options as buttons
 * (handled by `SlackInteractionsController`). An answer is shown as it is
 * written with Slack's own streaming where it can be (`SlackStreams`), and
 * a long one goes into a canvas (`SlackCanvases`).
 */
class SlackAdapter implements ChannelAdapter, DownloadsFiles
{
    public const string ACKNOWLEDGE_REACTION = 'eyes';

    /**
     * Slack allows 25 elements in an actions block.
     */
    private const int MAX_BUTTONS = 25;

    public function __construct(
        private readonly SlackApi $slack,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly SlackAssistantThreads $panelThreads,
        private readonly SlackStreams $streams,
        private readonly SlackCanvases $canvases,
    ) {}

    public function channel(): Channel
    {
        return Channel::Slack;
    }

    public function canEdit(): bool
    {
        return true;
    }

    public function canShowButtons(): bool
    {
        return true;
    }

    public function answersStrangers(): bool
    {
        return true;
    }

    public function sender(Model $connection, string $externalUserId): ?array
    {
        return $this->slack->user($this->install($connection), $externalUserId);
    }

    public function accountLinkUrl(InboundMessage $message): ?string
    {
        return null;
    }

    /**
     * "is thinking…" in a chat in Slack's Agents panel, a reaction anywhere else.
     */
    public function acknowledge(InboundMessage $message): void
    {
        $install = $this->install($message->connection);

        if ($message->isDirect && $this->panelThreads->showThinking($install, $message->context['channel'], $message->context['thread_ts'], $message->typed())) {
            return;
        }

        $this->slack->addReaction($install, $message->context['channel'], $message->messageRef, self::ACKNOWLEDGE_REACTION);
    }

    /**
     * The thread's earlier messages, for context. Only context: when Slack
     * refuses or can't be reached, the agent answers without them.
     */
    public function threadHistory(InboundMessage $message): array
    {
        if ($message->startsThread) {
            return [];
        }

        $install = $this->install($message->connection);

        try {
            $messages = $this->slack->threadMessages($install, $message->context['channel'], $message->context['thread_ts'], $message->messageRef);
        } catch (SlackApiException|ConnectionException $e) {
            report($e);

            return [];
        }

        return array_map(fn (array $entry): array => [
            'author' => $entry['user'] === null ? 'a bot' : "<@{$entry['user']}>",
            'text' => $entry['text'],
        ], $messages);
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->slack->postMessage(
            $this->install($message->connection),
            $message->context['channel'],
            $message->context['thread_ts'],
            $this->text($reply),
            $this->blocks($reply),
        );
    }

    /**
     * Into the conversation's thread. A conversation nobody wrote in yet (a
     * triggered agent posting its reply: `TriggerChannelPosts`) has none:
     * its first post goes in the channel and starts the thread, which then
     * becomes the conversation's, so a reply there carries it on.
     */
    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        $context = $conversation->context ?? [];
        $threadTs = filled($context['thread_ts'] ?? null) ? (string) $context['thread_ts'] : null;
        $reply = $this->withCanvas($conversation, $reply);

        $ts = $this->slack->postMessage(
            $this->install($conversation->connection),
            (string) $context['channel'],
            $threadTs,
            $this->text($reply),
            $this->blocks($reply),
        );

        if ($threadTs === null && $ts !== '') {
            $conversation->forceFill([
                'context' => [...$context, 'thread_ts' => $ts],
                'thread_key' => "{$context['channel']}:{$ts}",
            ])->save();
        }

        return $ts;
    }

    /**
     * `$messageId` is the placeholder's: while the answer is written it
     * streams (or edits the placeholder), and the finished reply ends the
     * stream or replaces the placeholder.
     */
    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $install = $this->install($conversation->connection);
        $context = $conversation->context ?? [];
        $channel = (string) ($context['channel'] ?? '');

        if ($reply->partial && $this->streams->show($install, $context, $messageId, $reply->textSoFar())) {
            return;
        }

        $stream = $reply->partial ? null : $this->streams->for($install, $channel, $messageId);

        if ($stream !== null) {
            $this->finishStream($install, $conversation, $messageId, $stream, $reply);

            return;
        }

        $reply = $this->withCanvas($conversation, $reply);

        $this->slack->updateMessage($install, $channel, $messageId, $this->text($reply), $this->blocks($reply));
    }

    /**
     * A long answer ends the stream with a link to its canvas; any other
     * ends it with the rest of its text and its buttons.
     *
     * @param  array{ts: string, sent: string}  $stream
     */
    private function finishStream(SlackWorkspace $install, ChannelConversation $conversation, string $placeholderTs, array $stream, ChannelReply $reply): void
    {
        $channel = (string) ($conversation->context['channel'] ?? '');
        $link = $this->canvases->wants($reply) ? $this->canvases->publish($install, $conversation->context ?? [], $reply, $this->canvasTitle($conversation)) : null;

        if ($link !== null) {
            $summary = $this->canvases->summary($reply, $link);
            $this->streams->finish($install, $channel, $placeholderTs, $stream, "\n\n…\n\n".$this->canvases->linkLine($link), $this->buttonBlocks($reply), $this->text($summary), $this->blocks($summary));

            return;
        }

        $this->streams->finish($install, $channel, $placeholderTs, $stream, SlackStreams::rest($stream, $reply->text), $this->buttonBlocks($reply), $this->text($reply), $this->blocks($reply));
    }

    /**
     * The reply, or its opening and a link to a canvas holding all of it.
     */
    private function withCanvas(ChannelConversation $conversation, ChannelReply $reply): ChannelReply
    {
        if (! $this->canvases->wants($reply)) {
            return $reply;
        }

        $link = $this->canvases->publish($this->install($conversation->connection), $conversation->context ?? [], $reply, $this->canvasTitle($conversation));

        return $link === null ? $reply : $this->canvases->summary($reply, $link);
    }

    private function canvasTitle(ChannelConversation $conversation): string
    {
        $title = trim((string) $conversation->session?->title);

        return $title !== '' ? $title : 'Answer from '.($conversation->deployment?->agent->name ?? 'your agent');
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        $context = $conversation->context ?? [];

        if (! isset($context['team_id'], $context['channel'], $context['thread_ts'])) {
            return null;
        }

        return "https://app.slack.com/client/{$context['team_id']}/{$context['channel']}/thread/{$context['channel']}-{$context['thread_ts']}";
    }

    /**
     * The message's plain text: what notifications and clients without
     * blocks show.
     */
    private function text(ChannelReply $reply): string
    {
        $text = SlackMarkdown::convert($reply->text);

        return $reply->footer === null ? $text : "{$text}\n\n_{$reply->footer}_";
    }

    /**
     * Blocks only when there is something to click: a plain reply is plain
     * text, which Slack renders and notifies best.
     *
     * @return list<array<string, mixed>>
     */
    private function blocks(ChannelReply $reply): array
    {
        if (($reply->approvals === null || $reply->approvals->isEmpty()) && $reply->question === null && $reply->choices === []) {
            return [];
        }

        $blocks = [];

        foreach ($this->sections(SlackMarkdown::convert($reply->text)) as $section) {
            $blocks[] = ['type' => 'section', 'text' => ['type' => 'mrkdwn', 'text' => $section]];
        }

        return [...$blocks, ...$this->buttonBlocks($reply)];
    }

    /**
     * The reply's buttons (approvals, a question's options, agents to pick
     * from) and its footer: what goes under its text.
     *
     * @return list<array<string, mixed>>
     */
    private function buttonBlocks(ChannelReply $reply): array
    {
        $blocks = [];

        if ($reply->approvals !== null && $reply->approvals->isNotEmpty()) {
            // The approval card without its header: the reply text above says what it is.
            $blocks = [...$blocks, ...array_slice($this->approvalLinks->slackBlocks('Approval needed', $reply->approvals), 1)];
        }

        if ($reply->question !== null && $reply->question['options'] !== []) {
            $blocks[] = [
                'type' => 'actions',
                'block_id' => 'agent_question',
                'elements' => array_map(fn (string $option): array => [
                    'type' => 'button',
                    'text' => ['type' => 'plain_text', 'text' => Str::limit($option, 70)],
                    'action_id' => 'agent_answer_'.md5($option),
                    'value' => $this->sealed->seal(['kind' => 'answer', 'action_id' => $reply->question['action_id'], 'answer' => $option]),
                ], array_slice($reply->question['options'], 0, self::MAX_BUTTONS)),
            ];
        }

        if ($reply->choices !== []) {
            $blocks[] = [
                'type' => 'actions',
                'block_id' => 'agent_pick',
                'elements' => array_map(fn (array $choice): array => [
                    'type' => 'button',
                    'text' => ['type' => 'plain_text', 'text' => Str::limit($choice['label'], 70)],
                    'action_id' => 'agent_pick_'.md5($choice['value']),
                    'value' => $choice['value'],
                ], array_slice($reply->choices, 0, self::MAX_BUTTONS)),
            ];
        }

        if ($reply->footer !== null) {
            $blocks[] = ['type' => 'context', 'elements' => [['type' => 'mrkdwn', 'text' => ChannelText::cap($reply->footer, 2900)]]];
        }

        return $blocks;
    }

    /**
     * A section's text is capped at 3,000 characters by Slack.
     *
     * @return list<string>
     */
    private function sections(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        return array_values(array_filter(mb_str_split(ChannelText::cap($text, 2900 * 10), 2900)));
    }

    private function install(Model $connection): SlackWorkspace
    {
        if (! $connection instanceof SlackWorkspace) {
            throw new InvalidArgumentException('Slack messages need a Slack app.');
        }

        return $connection;
    }

    public function download(Model $connection, ChannelFile $file): string
    {
        if (! $connection instanceof SlackWorkspace) {
            throw new InvalidArgumentException('Slack files are fetched through a Slack workspace.');
        }

        return $this->slack->downloadFile($connection, $file->ref);
    }
}
