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

    /**
     * Edits the placeholder into the reply's first part and sends the rest
     * after it.
     */
    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $chatId = (string) ($conversation->context ?? [])['chat_id'];
        $token = $this->token($conversation->connection);
        $parts = ChannelText::parts($this->text($reply), self::PART_CHARS);
        $keyboard = $this->keyboard($reply);
        $last = array_key_last($parts);

        $reply->sentParts()->each($parts, function (string $part, int $index) use ($token, $chatId, $messageId, $keyboard, $last): string {
            if ($index === 0) {
                $this->telegram->editMessageText($token, $chatId, $this->messageIdOf($messageId), $part, ['reply_markup' => $last === 0 ? $keyboard : null]);

                return $messageId;
            }

            return $this->sendPart($token, $chatId, $part, $index === $last ? $keyboard : null);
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
        $replyTo = isset($context['reply_to']) ? ['message_id' => (int) $context['reply_to'], 'allow_sending_without_reply' => true] : null;
        $last = array_key_last($parts);

        return (string) $reply->sentParts()->each($parts, fn (string $part, int $index): string => "{$chatId}:".$this->sendPart(
            $token,
            $chatId,
            $part,
            $index === $last ? $keyboard : null,
            $index === 0 ? $replyTo : null,
        ));
    }

    /**
     * Sends one message of a reply: the first answers the message it
     * replies to, the last carries the buttons.
     *
     * @param  array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}|null  $keyboard
     * @param  array{message_id: int, allow_sending_without_reply: bool}|null  $replyTo
     * @return string the message's id
     */
    private function sendPart(string $token, string $chatId, string $part, ?array $keyboard, ?array $replyTo = null): string
    {
        return $this->telegram->sendMessage($token, $chatId, $part, array_filter([
            'reply_markup' => $keyboard,
            'reply_parameters' => $replyTo,
        ]));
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
