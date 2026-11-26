<?php

namespace App\Services\Channels\Telegram;

use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Enums\Channels\Channel;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\TelegramBot;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Agents on Telegram, each through its own bot. Replies are plain text
 * (Telegram's Markdown needs every special character escaped, so the
 * agent's Markdown is shown as written), with an inline keyboard when there
 * is something to click; a placeholder is edited into the reply.
 *
 * Telegram has no email to match people on: they link their account once,
 * from a private chat with the bot, never from a group, where someone else
 * could open the link.
 *
 * A conversation's `context` holds `chat_id` and, in a group, `reply_to`
 * (the message the conversation answers).
 */
class TelegramAdapter implements ChannelAdapter, DownloadsFiles
{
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

    public function acknowledge(InboundMessage $message): void
    {
        try {
            $this->telegram->sendTyping($this->token($message->connection), $message->context['chat_id']);
        } catch (\Throwable) {
            // Best effort.
        }
    }

    public function threadHistory(InboundMessage $message): array
    {
        return [];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->send($message->connection, $message->context, $reply);
    }

    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        return $this->send($conversation->connection, $conversation->context ?? [], $reply);
    }

    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $context = $conversation->context ?? [];
        $parts = ChannelText::parts($this->text($reply), self::PART_CHARS);
        $keyboard = $this->keyboard($reply);

        $this->telegram->editMessageText(
            $this->token($conversation->connection),
            (string) $context['chat_id'],
            $this->messageIdOf($messageId),
            array_shift($parts),
            ['reply_markup' => $parts === [] ? $keyboard : null],
        );

        $this->sendParts($conversation->connection, (string) $context['chat_id'], $parts, $keyboard);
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

        $messageId = $this->sendParts(
            $connection,
            $chatId,
            ChannelText::parts($this->text($reply), self::PART_CHARS),
            $this->keyboard($reply),
            isset($context['reply_to']) ? ['message_id' => (int) $context['reply_to'], 'allow_sending_without_reply' => true] : null,
        );

        return "{$chatId}:{$messageId}";
    }

    /**
     * Sends a reply's parts in order: the first as the reply to the message
     * it answers, the last with the buttons.
     *
     * @param  list<string>  $parts
     * @param  array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}|null  $keyboard
     * @param  array{message_id: int, allow_sending_without_reply: bool}|null  $replyTo
     * @return string|null the last message's id, null when there was nothing to send
     */
    private function sendParts(Model $connection, string $chatId, array $parts, ?array $keyboard, ?array $replyTo = null): ?string
    {
        $messageId = null;
        $last = array_key_last($parts);

        foreach ($parts as $index => $part) {
            $messageId = $this->telegram->sendMessage($this->token($connection), $chatId, $part, array_filter([
                'reply_markup' => $index === $last ? $keyboard : null,
                'reply_parameters' => $index === 0 ? $replyTo : null,
            ]));
        }

        return $messageId;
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
