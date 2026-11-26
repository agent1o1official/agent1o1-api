<?php

namespace App\Services\Channels\Telegram;

use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelText;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Telegram Bot API calls agents need, with a bot's token.
 */
class TelegramApi
{
    public const int MAX_TEXT = 4096;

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
     * every request's `X-Telegram-Bot-Api-Secret-Token`.
     */
    public function setWebhook(string $token, string $url, string $secret): void
    {
        $this->call($token, 'setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ]);
    }

    public function deleteWebhook(string $token): void
    {
        $this->call($token, 'deleteWebhook');
    }

    /**
     * @param  array<string, mixed>  $extra  `reply_markup`, `reply_parameters`, …
     * @return string the sent message's id
     */
    public function sendMessage(string $token, string $chatId, string $text, array $extra = []): string
    {
        return (string) $this->call($token, 'sendMessage', [
            'chat_id' => $chatId,
            'text' => ChannelText::cap($text, self::MAX_TEXT),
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
            'text' => ChannelText::cap($text, self::MAX_TEXT),
            'link_preview_options' => ['is_disabled' => true],
            ...$extra,
        ]);
    }

    public function sendTyping(string $token, string $chatId): void
    {
        $this->call($token, 'sendChatAction', ['chat_id' => $chatId, 'action' => 'typing']);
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
            $response = Http::timeout(20)->get("https://api.telegram.org/file/bot{$token}/{$path}");
        } catch (ConnectionException) {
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
            $response = Http::timeout(15)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $parameters);
        } catch (ConnectionException) {
            throw new ChannelApiException('telegram', $method, ChannelApiException::CONNECTION_FAILED);
        }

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
