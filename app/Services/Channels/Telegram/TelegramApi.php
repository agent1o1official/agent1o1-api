<?php

namespace App\Services\Channels\Telegram;

use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Integrations\Telegram\TelegramClient;
use Agent1o1\Toolbox\Integrations\Web\LinkClient;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelText;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/**
 * The Telegram Bot API calls agents need, with a bot's token.
 */
class TelegramApi
{
    public const int MAX_TEXT = 4096;

    /** Updates an agent's bot is sent: messages, button presses, and being added to or removed from a chat. */
    public const array AGENT_UPDATES = ['message', 'callback_query', 'my_chat_member'];

    /** The largest file a bot may upload, in bytes. */
    public const int MAX_UPLOAD_BYTES = 50 * 1024 * 1024;

    /**
     * Who the token belongs to; throws when Telegram doesn't know it.
     *
     * @return array{id: string, username: string}
     */
    public function getMe(string $token): array
    {
        $bot = $this->call($token, 'getMe')->json('result');

        return ['id' => (string) $bot['id'], 'username' => (string) ($bot['username'] ?? '')];
    }

    /**
     * Points the bot's updates at `$url`; Telegram sends `$secret` back in
     * every request's `X-Telegram-Bot-Api-Secret-Token`. Updates waiting
     * from before are dropped unless `$dropPending` is false.
     */
    public function setWebhook(string $token, string $url, string $secret, bool $dropPending = true): void
    {
        $this->call($token, 'setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => self::AGENT_UPDATES,
            'drop_pending_updates' => $dropPending,
        ]);
    }

    public function deleteWebhook(string $token): void
    {
        $this->call($token, 'deleteWebhook');
    }

    /**
     * Formatted text (`parse_mode`) is sent whole: cutting it could split a
     * tag, and Telegram counts its limit after the tags are taken out.
     *
     * @param  array<string, mixed>  $extra  `reply_markup`, `reply_parameters`, `parse_mode`, `message_thread_id`, …
     * @return string the sent message's id
     */
    public function sendMessage(string $token, string $chatId, string $text, array $extra = []): string
    {
        return (string) $this->call($token, 'sendMessage', [
            'chat_id' => $chatId,
            'text' => isset($extra['parse_mode']) ? $text : ChannelText::cap($text, self::MAX_TEXT),
            'link_preview_options' => ['is_disabled' => true],
            ...$extra,
        ])->json('result.message_id');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function editMessageText(string $token, string $chatId, string $messageId, string $text, array $extra = []): void
    {
        $this->call($token, 'editMessageText', [
            'chat_id' => $chatId,
            'message_id' => (int) $messageId,
            'text' => isset($extra['parse_mode']) ? $text : ChannelText::cap($text, self::MAX_TEXT),
            'link_preview_options' => ['is_disabled' => true],
            ...$extra,
        ]);
    }

    public function sendTyping(string $token, string $chatId, ?string $topicId = null): void
    {
        $this->call($token, 'sendChatAction', array_filter([
            'chat_id' => $chatId,
            'action' => 'typing',
            'message_thread_id' => $topicId === null ? null : (int) $topicId,
        ]));
    }

    /**
     * Puts one emoji reaction on a message (👀: the agent picked it up).
     */
    public function react(string $token, string $chatId, string $messageId, string $emoji): void
    {
        $this->call($token, 'setMessageReaction', [
            'chat_id' => $chatId,
            'message_id' => (int) $messageId,
            'reaction' => [['type' => 'emoji', 'emoji' => $emoji]],
        ]);
    }

    /**
     * The bot's command menu, shown under the `/` button in every chat.
     *
     * @param  list<array{command: string, description: string}>  $commands
     */
    public function setMyCommands(string $token, array $commands): void
    {
        $this->call($token, 'setMyCommands', ['commands' => $commands]);
    }

    /**
     * What a private chat with the bot shows before anyone writes
     * (`description`, up to 512 characters) and on its profile
     * (`short_description`, up to 120).
     */
    public function setDescriptions(string $token, string $description, string $shortDescription): void
    {
        $this->call($token, 'setMyDescription', ['description' => Str::limit($description, 509)]);
        $this->call($token, 'setMyShortDescription', ['short_description' => Str::limit($shortDescription, 117)]);
    }

    /**
     * Uploads a file into a chat: an image as a photo, anything else as a
     * document.
     *
     * @param  array<string, mixed>  $extra  `caption`, `message_thread_id`, `reply_parameters`
     * @return string the sent message's id
     */
    public function sendFile(string $token, string $chatId, string $filename, string $contents, bool $asPhoto, array $extra = []): string
    {
        $method = $asPhoto ? 'sendPhoto' : 'sendDocument';
        $fields = collect(['chat_id' => $chatId, ...$extra])
            ->map(fn (mixed $value): string => is_array($value) ? (string) json_encode($value) : (string) $value)
            ->all();

        try {
            $response = TelegramClient::withToken($token)->withTimeout(60)->withBodyFormat(BodyFormat::Multipart)->send('POST', '/'.$method, body: [
                ...collect($fields)->map(fn (string $value, string $name): array => ['name' => $name, 'contents' => $value])->values()->all(),
                ['name' => $asPhoto ? 'photo' : 'document', 'contents' => $contents, 'filename' => $filename],
            ]);
        } catch (ApiUnreachable) {
            throw new ChannelApiException('telegram', $method, ChannelApiException::CONNECTION_FAILED);
        }

        return (string) $this->checked($response, $method)->json('result.message_id');
    }

    public function answerCallback(string $token, string $callbackId, ?string $text = null, bool $alert = false): void
    {
        $this->call($token, 'answerCallbackQuery', array_filter([
            'callback_query_id' => $callbackId,
            'text' => $text === null ? null : Str::limit($text, 190),
            'show_alert' => $alert,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * A file someone sent the bot, by its `file_id`. Bots may fetch files
     * up to 20 MB.
     *
     * @throws ChannelApiException
     */
    public function downloadFile(string $token, string $fileId): string
    {
        $path = (string) $this->call($token, 'getFile', ['file_id' => $fileId])->json('result.file_path');

        if ($path === '') {
            throw new ChannelApiException('telegram', 'file', 'no_file_path');
        }

        try {
            $response = LinkClient::withToken('')->withTimeout(20)->send('GET', "https://api.telegram.org/file/bot{$token}/{$path}");
        } catch (ApiUnreachable) {
            throw new ChannelApiException('telegram', 'file', ChannelApiException::CONNECTION_FAILED);
        }

        if (! $response->successful()) {
            throw new ChannelApiException('telegram', 'file', "http_{$response->status()}");
        }

        return $response->body();
    }

    /**
     * The token is part of the URL, so a call that never connects is
     * rethrown without it: the framework's message would carry the URL
     * into logs and message rows.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function call(string $token, string $method, array $parameters = []): Response
    {
        try {
            $response = TelegramClient::withToken($token)->withTimeout(15)->send('POST', '/'.$method, body: $parameters);
        } catch (ApiUnreachable) {
            throw new ChannelApiException('telegram', $method, ChannelApiException::CONNECTION_FAILED);
        }

        return $this->checked($response, $method);
    }

    /**
     * Whether Telegram refused a message for its formatting (a tag it
     * couldn't parse), so it can be sent again as plain text.
     */
    public static function isFormattingError(ChannelApiException $e): bool
    {
        return $e->channel === 'telegram' && str_contains(Str::lower($e->error), "can't parse entities");
    }

    private function checked(Response $response, string $method): Response
    {
        if ($response->status() === 429) {
            throw new ChannelApiException('telegram', $method, 'ratelimited', max(1, (int) $response->json('parameters.retry_after', 1)));
        }

        if ($response->serverError()) {
            throw new ChannelApiException('telegram', $method, "http_{$response->status()}");
        }

        if ($response->json('ok') !== true) {
            throw new ChannelApiException('telegram', $method, (string) ($response->json('description') ?? "http_{$response->status()}"));
        }

        return $response;
    }
}
