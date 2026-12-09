<?php

namespace App\Services\Channels\WhatsApp;

use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use App\Integrations\WhatsApp\WhatsAppClient;
use App\Models\Channels\WhatsAppNumber;
use App\Services\Channels\ChannelApiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/**
 * Meta's WhatsApp Cloud API, for one business number.
 *
 * WhatsApp only lets a business message someone within 24 hours of their
 * last message to it; a reply later than that (an approval decided the next
 * day, say) is refused with `131047` and recorded as failed.
 */
class WhatsAppApi
{
    public const int MAX_TEXT = 4096;

    /**
     * Longest value for a template's body variable.
     */
    public const int MAX_TEMPLATE_PARAMETER = 1024;

    /**
     * Meta's error when a free-form message is sent outside the 24-hour
     * customer service window.
     */
    public const string OUTSIDE_WINDOW = 'error_131047';

    /**
     * The number's display form and business name; throws when the id or
     * token is wrong.
     *
     * @return array{display_phone: string|null, verified_name: string|null}
     */
    public function describe(string $phoneNumberId, string $accessToken): array
    {
        $response = $this->call($accessToken, 'get', "{$phoneNumberId}?fields=display_phone_number,verified_name");

        return ['display_phone' => $response->json('display_phone_number'), 'verified_name' => $response->json('verified_name')];
    }

    /**
     * @param  array<string, mixed>  $message  the message body after `to` (`type` and its object)
     * @return string the sent message's id
     */
    public function send(WhatsAppNumber $number, string $to, array $message, ?string $replyTo = null): string
    {
        return (string) $this->call((string) $number->access_token, 'post', "{$number->phone_number_id}/messages", array_filter([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'context' => $replyTo === null ? null : ['message_id' => $replyTo],
            ...$message,
        ], fn (mixed $value): bool => $value !== null))->json('messages.0.id');
    }

    /**
     * Marks a message read and shows "typing…" until the reply is sent.
     */
    public function markReadAndTyping(WhatsAppNumber $number, string $messageId): void
    {
        $this->call((string) $number->access_token, 'post', "{$number->phone_number_id}/messages", [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
            'typing_indicator' => ['type' => 'text'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    /**
     * A file someone sent the number, by its media id: looked up for a
     * short-lived URL, then fetched with the number's token. One Meta says
     * is over `$maxBytes` is refused before any of it is read.
     *
     * @throws ChannelApiException
     */
    public function downloadMedia(WhatsAppNumber $number, string $mediaId, ?int $maxBytes = null): string
    {
        $media = $this->call((string) $number->access_token, 'get', $mediaId);
        $url = (string) $media->json('url');

        if ($maxBytes !== null && (int) $media->json('file_size') > $maxBytes) {
            throw new ChannelApiException('whatsapp', 'media', 'too_large');
        }

        if ($url === '') {
            throw new ChannelApiException('whatsapp', 'media', 'http_0');
        }

        try {
            return WhatsAppClient::withToken((string) $number->access_token)->withTimeout(20)->download($url)->content;
        } catch (ApiRequestFailed $e) {
            throw new ChannelApiException('whatsapp', 'media', "http_{$e->status()}");
        }
    }

    /**
     * Sends an approved message template, `$text` filling its one body
     * variable: how a reply reaches someone whose 24-hour window closed.
     *
     * @throws ChannelApiException
     */
    public function sendTemplate(WhatsAppNumber $number, string $to, string $text): string
    {
        // Template variables can't hold new lines, tabs or runs of spaces.
        $parameter = Str::limit(trim((string) preg_replace('/\s+/', ' ', $text)), self::MAX_TEMPLATE_PARAMETER - 3);

        return $this->send($number, $to, ['type' => 'template', 'template' => [
            'name' => (string) $number->template_name,
            'language' => ['code' => (string) ($number->template_language ?: 'en')],
            'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $parameter]]]],
        ]]);
    }

    private function call(string $accessToken, string $method, string $path, array $body = []): Response
    {
        $response = WhatsAppClient::withToken($accessToken)->withTimeout(15)->send(strtoupper($method), '/'.$path, body: $method === 'get' ? null : $body);

        $code = (int) $response->json('error.code');

        if ($response->status() === 429 || in_array($code, [4, 80007, 130429, 131056], true)) {
            throw new ChannelApiException('whatsapp', $path, 'ratelimited', 60);
        }

        if ($response->failed()) {
            throw new ChannelApiException('whatsapp', $path, $code !== 0 && ! $response->serverError() ? "error_{$code}" : "http_{$response->status()}");
        }

        return $response;
    }
}
