<?php

namespace App\Services\Channels;

use App\Models\Channels\ChannelMessage;

/**
 * Which messages of a reply split into several (`ChannelText::parts()`)
 * have gone out, kept on the reply's outbox row so a retry after a failed
 * part sends only what's left instead of the whole reply again. It also
 * remembers whether the reply went out by editing its placeholder or by
 * posting, so a retry carries on the same way.
 *
 * Without a row (a reply outside the outbox) nothing is kept.
 */
final class SentParts
{
    public const string EDIT = 'edit';

    public const string POST = 'post';

    public function __construct(private readonly ?ChannelMessage $row = null) {}

    /**
     * Sends each message not sent yet, in order.
     *
     * @template TMessage
     *
     * @param  list<TMessage>  $messages
     * @param  callable(TMessage, int): string  $send  sends one message, returning its id
     * @return string|null the last message's id, null when there were none
     */
    public function each(array $messages, callable $send): ?string
    {
        $messageId = null;

        foreach ($messages as $index => $message) {
            $messageId = $this->sentAs($index) ?? $this->record($index, $send($message, $index));
        }

        return $messageId;
    }

    /**
     * Whether any message of the reply has gone out.
     */
    public function started(): bool
    {
        return ($this->row?->payload['parts'] ?? []) !== [];
    }

    /**
     * How the reply is going out (`EDIT` or `POST`), null before it starts.
     */
    public function mode(): ?string
    {
        return $this->row?->payload['mode'] ?? null;
    }

    public function begin(string $mode): void
    {
        $this->save(['mode' => $mode]);
    }

    private function sentAs(int $index): ?string
    {
        return $this->row?->payload['parts'][$index] ?? null;
    }

    private function record(int $index, string $messageId): string
    {
        $parts = $this->row?->payload['parts'] ?? [];
        $parts[$index] = $messageId;

        $this->save(['parts' => $parts]);

        return $messageId;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function save(array $values): void
    {
        $this->row?->forceFill(['payload' => [...($this->row->payload ?? []), ...$values]])->save();
    }
}
