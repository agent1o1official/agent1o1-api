<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\TelegramBot;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelButtons;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\Telegram\TelegramAdapter;
use App\Services\Channels\Telegram\TelegramApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * One update for an agent's Telegram bot:
 *
 * - A button press (`callback_query`): handed to `ChannelButtons`.
 * - `/start`, `/help`: how to use the bot. `/new`: the private chat starts
 *   a fresh conversation.
 * - A message: in a private chat, always for the agent (the whole chat is
 *   one conversation until `/new`). In a group, only when the bot is
 *   mentioned, replied to, or sent `/ask`; a reply to one of its messages
 *   carries that conversation on, anything else starts one. A bot that
 *   doesn't answer in groups (`answers_groups`) points people to a private
 *   chat instead. In a forum, the reply goes to the topic asked in.
 * - The bot added to or removed from a group or channel (`my_chat_member`):
 *   remembered, so a scheduled agent can post there.
 */
class HandleTelegramUpdateJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $update
     */
    public function __construct(public string $botId, public array $update)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(TelegramApi $telegram, TelegramAdapter $adapter, ChannelInbox $inbox, ChannelButtons $buttons, ButtonIds $buttonIds): void
    {
        $bot = TelegramBot::query()->find($this->botId);

        if ($bot === null || ! $bot->isConnected()) {
            return;
        }

        if (is_array($this->update['my_chat_member'] ?? null)) {
            $this->membership($bot, $this->update['my_chat_member']);

            return;
        }

        if (is_array($this->update['callback_query'] ?? null)) {
            $this->button($bot, $this->update['callback_query'], $telegram, $adapter, $buttons, $buttonIds);

            return;
        }

        $message = $this->update['message'] ?? null;

        if (! is_array($message) || ($message['from']['is_bot'] ?? false)) {
            return;
        }

        // A photo or document carries its text as a caption.
        $files = $this->files($message);
        $message['text'] ??= $message['caption'] ?? ($files === [] ? null : '');

        if (! is_string($message['text'])) {
            return;
        }

        $chatId = (string) $message['chat']['id'];
        $isPrivate = ($message['chat']['type'] ?? null) === 'private';
        $topicId = ($message['is_topic_message'] ?? false) && isset($message['message_thread_id']) ? (string) $message['message_thread_id'] : null;
        $inTopic = $topicId === null ? [] : ['message_thread_id' => (int) $topicId];
        $text = $this->withoutBotName($bot, (string) $message['text']);
        $command = Str::lower(Str::before($text.' ', ' '));
        $repliedToBot = (string) ($message['reply_to_message']['from']['id'] ?? '') === $bot->bot_id;
        $addressed = $isPrivate || $repliedToBot || in_array($command, ['/ask', '/start', '/help'], true) || str_contains((string) $message['text'], "@{$bot->bot_username}");

        if (! $isPrivate && ! collect($bot->chats ?? [])->contains(fn (array $chat): bool => (string) $chat['id'] === $chatId)) {
            $bot->rememberChat(['id' => $chatId, 'title' => (string) ($message['chat']['title'] ?? $chatId), 'type' => (string) $message['chat']['type']], isMember: true);
        }

        if (! $isPrivate && ! $bot->answers_groups) {
            if ($addressed) {
                $telegram->sendMessage((string) $bot->bot_token, $chatId, "{$bot->agent->name} only answers in a private chat: https://t.me/{$bot->bot_username}", $inTopic);
            }

            return;
        }

        if (in_array($command, ['/start', '/help'], true)) {
            $telegram->sendMessage((string) $bot->bot_token, $chatId, $isPrivate
                ? "Hi! I'm {$bot->agent->name}. Ask me anything: type, send a voice message, a photo or a document. /new starts a fresh conversation, /stop stops an answer."
                : "Mention @{$bot->bot_username} or reply to me to ask {$bot->agent->name} something.", $inTopic);

            return;
        }

        if ($command === '/new' && $isPrivate) {
            ChannelConversation::query()->onConnection($bot)->where('thread_key', $chatId)->update(['thread_key' => "{$chatId}:ended:".now()->getTimestampMs()]);
            $telegram->sendMessage((string) $bot->bot_token, $chatId, 'Starting fresh. What would you like to ask?');

            return;
        }

        if (! $addressed) {
            return;
        }

        $text = $command === '/ask' ? trim(Str::after($text.' ', ' ')) : $text;

        $inbox->receive(new InboundMessage(
            channel: Channel::Telegram,
            connection: $bot,
            eventId: (string) ($this->update['update_id'] ?? "{$chatId}:{$message['message_id']}"),
            externalUserId: (string) $message['from']['id'],
            place: $chatId,
            threadKey: $isPrivate ? $chatId : $this->groupThread($bot, $chatId, $message, $repliedToBot),
            messageRef: (string) $message['message_id'],
            text: $text,
            context: array_filter([
                'chat_id' => $chatId,
                'chat_type' => (string) $message['chat']['type'],
                'reply_to' => $isPrivate ? null : (string) $message['message_id'],
                'topic_id' => $topicId,
                'quoted' => $repliedToBot ? null : $this->quoted($message),
                'sender_name' => trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? '')) ?: ($message['from']['username'] ?? null),
            ], fn (mixed $value): bool => $value !== null),
            isDirect: $isPrivate,
            startsThread: true,
            files: $files,
        ));
    }

    /**
     * A reply to one of the bot's messages continues that message's
     * conversation; anything else starts its own.
     *
     * @param  array<string, mixed>  $message
     */
    private function groupThread(TelegramBot $bot, string $chatId, array $message, bool $repliedToBot): string
    {
        if ($repliedToBot) {
            $conversation = ChannelMessage::query()
                ->where('external_message_id', "{$chatId}:{$message['reply_to_message']['message_id']}")
                ->whereHas('conversation', fn ($query) => $query->onConnection($bot))
                ->with('conversation')
                ->latest()
                ->first()
                ?->conversation;

            if ($conversation !== null) {
                return $conversation->thread_key;
            }
        }

        return "{$chatId}:{$message['message_id']}";
    }

    /**
     * @param  array<string, mixed>  $callback
     */
    private function button(TelegramBot $bot, array $callback, TelegramApi $telegram, TelegramAdapter $adapter, ChannelButtons $buttons, ButtonIds $buttonIds): void
    {
        $token = (string) $bot->bot_token;
        $value = $buttonIds->resolve((string) ($callback['data'] ?? ''));

        if ($value === null) {
            $telegram->answerCallback($token, (string) $callback['id'], 'This button has expired.', alert: true);

            return;
        }

        $who = (string) ($callback['from']['first_name'] ?? 'someone');
        $outcome = $buttons->click($bot, $adapter, (string) $callback['from']['id'], $value, $who);

        if (! $outcome->settled) {
            $telegram->answerCallback($token, (string) $callback['id'], $outcome->text, alert: true);

            return;
        }

        $telegram->answerCallback($token, (string) $callback['id'], 'Done');

        $chatId = (string) ($callback['message']['chat']['id'] ?? '');
        $messageId = (string) ($callback['message']['message_id'] ?? '');

        if ($chatId !== '' && $messageId !== '') {
            $original = $outcome->keepMessage ? (string) ($callback['message']['text'] ?? '') : '';
            $telegram->editMessageText($token, $chatId, $messageId, $adapter->text(ChannelReply::text(trim("{$original}\n\n{$outcome->text}"))));
        }
    }

    /**
     * Keeps the bot's list of groups and channels current: added (as a
     * member or admin), or removed. Private chats aren't listed.
     *
     * @param  array<string, mixed>  $update
     */
    private function membership(TelegramBot $bot, array $update): void
    {
        $chat = $update['chat'] ?? [];
        $type = (string) ($chat['type'] ?? '');

        if (! isset($chat['id']) || ! in_array($type, ['group', 'supergroup', 'channel'], true)) {
            return;
        }

        $status = (string) ($update['new_chat_member']['status'] ?? '');

        $bot->rememberChat(
            ['id' => (string) $chat['id'], 'title' => (string) ($chat['title'] ?? $chat['username'] ?? $chat['id']), 'type' => $type],
            isMember: in_array($status, ['member', 'administrator', 'creator', 'restricted'], true),
        );
    }

    /**
     * The message someone replied to when asking, so the agent can read
     * what they're asking about.
     *
     * @param  array<string, mixed>  $message
     * @return array{author: string, text: string}|null
     */
    private function quoted(array $message): ?array
    {
        $quoted = $message['reply_to_message'] ?? null;

        // A forum's messages "reply" to the topic's first message.
        if (! is_array($quoted) || ($quoted['forum_topic_created'] ?? null) !== null) {
            return null;
        }

        $text = trim((string) ($quoted['text'] ?? $quoted['caption'] ?? ''));

        if ($text === '') {
            return null;
        }

        $author = trim(($quoted['from']['first_name'] ?? '').' '.($quoted['from']['last_name'] ?? '')) ?: (string) ($quoted['from']['username'] ?? 'Someone');

        return ['author' => $author, 'text' => Str::limit($text, 2000)];
    }

    private function withoutBotName(TelegramBot $bot, string $text): string
    {
        $text = str_ireplace(["@{$bot->bot_username}"], '', $text);

        return trim((string) preg_replace('/[ \t]{2,}/', ' ', $text));
    }

    /**
     * A photo (its largest size), a document, or a voice message or audio
     * file (transcribed for the agent: `ChannelAttachments`) sent with the
     * message.
     *
     * @param  array<string, mixed>  $message
     * @return list<ChannelFile>
     */
    private function files(array $message): array
    {
        if (is_array($message['document'] ?? null) && isset($message['document']['file_id'])) {
            $document = $message['document'];

            return [new ChannelFile((string) $document['file_id'], (string) ($document['file_name'] ?? 'document'), $document['mime_type'] ?? null, isset($document['file_size']) ? (int) $document['file_size'] : null)];
        }

        foreach (['voice' => 'voice.ogg', 'audio' => 'audio'] as $kind => $name) {
            if (is_array($message[$kind] ?? null) && isset($message[$kind]['file_id'])) {
                $audio = $message[$kind];

                return [new ChannelFile((string) $audio['file_id'], (string) ($audio['file_name'] ?? $name), $audio['mime_type'] ?? 'audio/ogg', isset($audio['file_size']) ? (int) $audio['file_size'] : null)];
            }
        }

        if (is_array($message['photo'] ?? null) && $message['photo'] !== []) {
            $photo = collect($message['photo'])->sortBy(fn (array $size): int => (int) ($size['file_size'] ?? (($size['width'] ?? 0) * ($size['height'] ?? 0))))->last();

            return [new ChannelFile((string) $photo['file_id'], 'photo.jpg', 'image/jpeg', isset($photo['file_size']) ? (int) $photo['file_size'] : null)];
        }

        return [];
    }
}
