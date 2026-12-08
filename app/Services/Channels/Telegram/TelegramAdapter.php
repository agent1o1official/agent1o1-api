<?php

namespace App\Services\Channels\Telegram;

use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Contracts\Channels\SendsFiles;
use App\Enums\Channels\Channel;
use App\Models\Agents\AgentAction;
use App\Models\Artifacts\Artifact;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\TelegramBot;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Agents on Telegram, each through its own bot. Replies are the agent's
 * Markdown as Telegram HTML (`TelegramFormat`), sent as plain text when
 * Telegram can't parse it, with an inline keyboard when there is something
 * to click; a placeholder is edited into the reply. Files the agent made
 * follow the reply as photos or documents (`SendsFiles`).
 *
 * Telegram has no email to match people on: they link their account once,
 * from a private chat with the bot, never from a group, where someone else
 * could open the link.
 *
 * A conversation's `context` holds `chat_id` and, in a group, `reply_to`
 * (the message the conversation answers) and, in a forum, `topic_id` (the
 * topic it was asked in). A message that replied to someone else's carries
 * that message as `quoted`, for the agent to read.
 */
class TelegramAdapter implements ChannelAdapter, DownloadsFiles, SendsFiles
{
    /** The reaction put on a message the agent picked up. */
    public const string PICKED_UP = '👀';

    /** A long reply is split into messages this long, under Telegram's 4,096. */
    private const int PART_CHARS = 4000;

    public function __construct(
        private readonly TelegramApi $telegram,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ButtonIds $buttonIds,
        private readonly ChannelAccountLinks $links,
    ) {}

    public function channel(): Channel
    {
        return Channel::Telegram;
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
        return null;
    }

    public function accountLinkUrl(InboundMessage $message): ?string
    {
        if (! $message->isDirect) {
            return null;
        }

        return $this->links->url(Channel::Telegram, $this->bot($message->connection), $message->externalUserId, $message->context['sender_name'] ?? null);
    }

    /**
     * Shows the bot typing and reacts 👀 to the message, each best effort
     * (reactions can be switched off in a chat).
     */
    public function acknowledge(InboundMessage $message): void
    {
        $token = $this->token($message->connection);
        $chatId = (string) $message->context['chat_id'];

        try {
            $this->telegram->sendTyping($token, $chatId, $message->context['topic_id'] ?? null);
        } catch (\Throwable) {
            // Best effort.
        }

        try {
            $this->telegram->react($token, $chatId, $message->messageRef, self::PICKED_UP);
        } catch (\Throwable) {
            // Best effort.
        }
    }

    /**
     * The message someone replied to when they asked, when it wasn't the
     * bot's own: Telegram doesn't let bots read a chat's history, but it
     * sends the message a reply answers.
     */
    public function threadHistory(InboundMessage $message): array
    {
        $quoted = $message->context['quoted'] ?? null;

        if (! is_array($quoted) || trim((string) ($quoted['text'] ?? '')) === '') {
            return [];
        }

        return [['author' => (string) ($quoted['author'] ?? 'Someone'), 'text' => (string) $quoted['text']]];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->send($message->connection, $message->context, $reply);
    }

    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        return $this->send($conversation->connection, $conversation->context ?? [], $reply);
    }

    /**
     * Edits the placeholder into the reply's first part and sends the rest
     * after it.
     */
    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $chatId = (string) ($conversation->context ?? [])['chat_id'];
        $topicId = $conversation->context['topic_id'] ?? null;
        $token = $this->token($conversation->connection);
        $parts = ChannelText::parts($this->text($reply), self::PART_CHARS);
        $keyboard = $this->keyboard($reply);
        $last = array_key_last($parts);

        $reply->sentParts()->each($parts, function (string $part, int $index) use ($token, $chatId, $topicId, $messageId, $keyboard, $last): string {
            if ($index === 0) {
                $this->formatted(fn (string $text, array $format) => $this->telegram->editMessageText($token, $chatId, $this->messageIdOf($messageId), $text, [
                    'reply_markup' => $last === 0 ? $keyboard : null,
                    ...$format,
                ]), $part);

                return $messageId;
            }

            return $this->sendPart($token, $chatId, $part, $index === $last ? $keyboard : null, topicId: $topicId);
        });
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        $bot = $conversation->connection;

        return $bot instanceof TelegramBot && $bot->bot_username !== null && ($conversation->context['chat_type'] ?? null) === 'private'
            ? "https://t.me/{$bot->bot_username}"
            : null;
    }

    /**
     * The plain text a settled button leaves in place of its keyboard.
     */
    public function text(ChannelReply $reply): string
    {
        $text = $reply->text;

        foreach ($reply->approvals ?? [] as $action) {
            /** @var AgentAction $action */
            $text .= "\n\n• {$action->tool_name}";
        }

        return $reply->footer === null ? $text : "{$text}\n\n{$reply->footer}";
    }

    /**
     * @param  array<string, mixed>  $context
     * @return string `<chat id>:<message id>`, so a reply to it can be traced back
     */
    private function send(Model $connection, array $context, ChannelReply $reply): string
    {
        $chatId = (string) $context['chat_id'];
        $token = $this->token($connection);
        $parts = ChannelText::parts($this->text($reply), self::PART_CHARS);
        $keyboard = $this->keyboard($reply);
        $replyTo = $this->replyTo($context);
        $last = array_key_last($parts);

        return (string) $reply->sentParts()->each($parts, fn (string $part, int $index): string => "{$chatId}:".$this->sendPart(
            $token,
            $chatId,
            $part,
            $index === $last ? $keyboard : null,
            $index === 0 ? $replyTo : null,
            $context['topic_id'] ?? null,
        ));
    }

    public function canSendFile(Artifact $artifact): bool
    {
        return $artifact->size !== null && $artifact->size > 0 && $artifact->size <= TelegramApi::MAX_UPLOAD_BYTES;
    }

    /**
     * Images Telegram shows inline (JPEG, PNG, WebP up to 10 MB) go as
     * photos, so they can be seen without opening them; anything else as a
     * document.
     */
    public function sendFile(ChannelConversation $conversation, Artifact $artifact, string $contents): string
    {
        $context = $conversation->context ?? [];
        $chatId = (string) $context['chat_id'];
        $asPhoto = in_array($artifact->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true) && strlen($contents) <= 10 * 1024 * 1024;

        return "{$chatId}:".$this->telegram->sendFile($this->token($conversation->connection), $chatId, $artifact->filename, $contents, $asPhoto, array_filter([
            'message_thread_id' => isset($context['topic_id']) ? (int) $context['topic_id'] : null,
            'reply_parameters' => $this->replyTo($context),
        ]));
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{message_id: int, allow_sending_without_reply: bool}|null
     */
    private function replyTo(array $context): ?array
    {
        return isset($context['reply_to']) ? ['message_id' => (int) $context['reply_to'], 'allow_sending_without_reply' => true] : null;
    }

    /**
     * Sends `$markdown` as HTML, or as written when Telegram can't parse the
     * HTML (tags the converter left overlapping).
     *
     * @template T
     *
     * @param  \Closure(string, array<string, string>): T  $send
     * @return T
     */
    private function formatted(\Closure $send, string $markdown): mixed
    {
        try {
            return $send(TelegramFormat::html($markdown), ['parse_mode' => 'HTML']);
        } catch (ChannelApiException $e) {
            if (! TelegramApi::isFormattingError($e)) {
                throw $e;
            }

            return $send($markdown, []);
        }
    }

    /**
     * Sends one message of a reply: the first answers the message it
     * replies to, the last carries the buttons.
     *
     * @param  array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}|null  $keyboard
     * @param  array{message_id: int, allow_sending_without_reply: bool}|null  $replyTo
     * @return string the message's id
     */
    private function sendPart(string $token, string $chatId, string $part, ?array $keyboard, ?array $replyTo = null, ?string $topicId = null): string
    {
        return $this->formatted(fn (string $text, array $format): string => $this->telegram->sendMessage($token, $chatId, $text, array_filter([
            'reply_markup' => $keyboard,
            'reply_parameters' => $replyTo,
            'message_thread_id' => $topicId === null ? null : (int) $topicId,
            ...$format,
        ])), $part);
    }

    /**
     * @return array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}|null
     */
    private function keyboard(ChannelReply $reply): ?array
    {
        $rows = [];

        foreach ($reply->approvals ?? [] as $action) {
            /** @var AgentAction $action */
            if ($action->hasNamedApprovers()) {
                continue;
            }

            $rows[] = [
                $this->button("Approve {$action->tool_name}", $this->approvalLinks->value($action, ChatApprovalLinks::APPROVE)),
                $this->button('Reject', $this->approvalLinks->value($action, ChatApprovalLinks::REJECT)),
            ];
        }

        foreach ($reply->question['options'] ?? [] as $option) {
            $rows[] = [$this->button($option, $this->sealed->seal(['kind' => 'answer', 'action_id' => (string) $reply->question['action_id'], 'answer' => $option]))];
        }

        foreach ($reply->choices as $choice) {
            $rows[] = [$this->button($choice['label'], $choice['value'])];
        }

        return $rows === [] ? null : ['inline_keyboard' => $rows];
    }

    /**
     * @return array{text: string, callback_data: string}
     */
    private function button(string $label, string $sealedValue): array
    {
        return ['text' => mb_substr($label, 0, 60), 'callback_data' => $this->buttonIds->for($sealedValue, 'tg')];
    }

    private function messageIdOf(string $externalId): string
    {
        return str_contains($externalId, ':') ? substr($externalId, strrpos($externalId, ':') + 1) : $externalId;
    }

    private function token(Model $connection): string
    {
        return (string) $this->bot($connection)->bot_token;
    }

    private function bot(Model $connection): TelegramBot
    {
        if (! $connection instanceof TelegramBot) {
            throw new InvalidArgumentException('Telegram messages need a Telegram bot.');
        }

        return $connection;
    }

    public function download(Model $connection, ChannelFile $file): string
    {
        if (! $connection instanceof TelegramBot) {
            throw new InvalidArgumentException('Telegram files are fetched through a Telegram bot.');
        }

        return $this->telegram->downloadFile((string) $connection->bot_token, $file->ref);
    }
}
