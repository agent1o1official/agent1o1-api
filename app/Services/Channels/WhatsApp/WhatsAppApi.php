<?php

namespace App\Services\Channels\WhatsApp;

use App\Models\Channels\WhatsAppNumber;
use App\Services\Channels\ChannelApiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Meta's WhatsApp Cloud API, for one business number.
 *
 * WhatsApp only lets a business message someone within 24 hours of their
 * last message to it; a reply later than that (an approval decided the next
 * day, say) is refused with `131047` and recorded as failed.
 */
class WhatsAppApi
{
    public const string BASE = 'https://graph.facebook.com/v21.0/';

    public const int MAX_TEXT = 4096;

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
    private function call(string $accessToken, string $method, string $path, array $body = []): Response
    {
        $request = Http::withToken($accessToken)->timeout(15)->asJson();
        $response = $method === 'get' ? $request->get(self::BASE.$path) : $request->post(self::BASE.$path, $body);

        $code = (int) $response->json('error.code');

        if ($response->status() === 429 || in_array($code, [4, 80007, 130429, 131056], true)) {
            throw new ChannelApiException('whatsapp', $path, 'ratelimited', 60);
        }

        if ($response->failed()) {
            throw new ChannelApiException('whatsapp', $path, $code !== 0 ? "error_{$code}" : "http_{$response->status()}");
        }

        return $response;
    }
}
