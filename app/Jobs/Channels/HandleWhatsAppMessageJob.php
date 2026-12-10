<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\WhatsAppNumber;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelButtons;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\WhatsApp\WhatsAppAdapter;
use App\Services\Channels\WhatsApp\WhatsAppApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * One message to an agent's WhatsApp number. Each person's chat is one
 * conversation until they send `new`. A tapped reply button or list row
 * is handed to `ChannelButtons`; text goes to the agent. Media and other
 * message types get a short note that only text is read.
 */
class HandleWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $message  one of the webhook's `messages`
     */
    public function __construct(public string $numberId, public array $message, public ?string $senderName = null)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(WhatsAppApi $whatsapp, WhatsAppAdapter $adapter, ChannelInbox $inbox, ChannelButtons $buttons, ButtonIds $buttonIds): void
    {
        $number = WhatsAppNumber::query()->with('agent')->find($this->numberId);
        $from = (string) ($this->message['from'] ?? '');
        $messageId = (string) ($this->message['id'] ?? '');

        if ($number === null || ! $number->isConnected() || $from === '' || $messageId === '') {
            return;
        }

        $say = fn (string $text): string => $whatsapp->send($number, $from, ['type' => 'text', 'text' => ['body' => $text]], $messageId);
        $type = (string) ($this->message['type'] ?? '');

        if ($type === 'interactive') {
            $reply = $this->message['interactive']['button_reply'] ?? $this->message['interactive']['list_reply'] ?? [];
            $value = $buttonIds->resolve((string) ($reply['id'] ?? ''));

            $say($value === null
                ? 'That choice has expired.'
                : $buttons->click($number, $adapter, $from, $value, $this->senderName ?? 'you')->text);

            return;
        }

        if (! in_array($type, ['text', 'image', 'document'], true)) {
            $say('I can read text, images and documents. Send your question as one of those.');

            return;
        }

        $media = $type === 'text' ? null : ($this->message[$type] ?? null);
        $files = is_array($media) && isset($media['id'])
            ? [new ChannelFile((string) $media['id'], (string) ($media['filename'] ?? ($type === 'image' ? 'image.jpg' : 'document')), $media['mime_type'] ?? null)]
            : [];

        $text = trim((string) ($type === 'text' ? ($this->message['text']['body'] ?? '') : ($media['caption'] ?? '')));

        if (in_array(Str::lower($text), ['new', '/new'], true)) {
            ChannelConversation::query()->onConnection($number)->where('thread_key', $from)->update(['thread_key' => "{$from}:ended:".now()->getTimestampMs()]);
            $say('Starting fresh. What would you like to ask?');

            return;
        }

        $inbox->receive(new InboundMessage(
            channel: Channel::Whatsapp,
            connection: $number,
            eventId: $messageId,
            externalUserId: $from,
            place: (string) $number->phone_number_id,
            threadKey: $from,
            messageRef: $messageId,
            text: $text,
            context: array_filter(['to' => $from, 'last_message_id' => $messageId, 'sender_name' => $this->senderName], fn (mixed $value): bool => $value !== null),
            isDirect: true,
            startsThread: true,
            files: $files,
        ));
    }
}
