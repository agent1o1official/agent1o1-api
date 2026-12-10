<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use Illuminate\Database\Eloquent\Model;

/**
 * A message someone sent an agent on a channel, in the same shape whatever
 * the channel: what the router, the inbox and the replies work from.
 *
 * `threadKey` identifies the thread a reply continues (for Slack,
 * `<channel id>:<thread ts>`), `place` where it was posted (the Slack
 * channel id, matched against `channel` deployments) and `context` what
 * replying there needs.
 */
final readonly class InboundMessage
{
    /**
     * @param  array<string, mixed>  $context
     * @param  list<ChannelFile>  $files  sent with the message
     * @param  string|null  $typedText  the text as sent, when routing has since rewritten `text`
     */
    public function __construct(
        public Channel $channel,
        public Model $connection,
        public string $eventId,
        public string $externalUserId,
        public string $place,
        public string $threadKey,
        public string $messageRef,
        public string $text,
        public array $context,
        public bool $isDirect,
        public bool $startsThread,
        public array $files = [],
        public ?string $typedText = null,
    ) {}

    /**
     * The same message with `$text` for the agent; what was typed is kept.
     */
    public function withText(string $text): self
    {
        return new self(
            $this->channel, $this->connection, $this->eventId, $this->externalUserId, $this->place,
            $this->threadKey, $this->messageRef, $text, $this->context, $this->isDirect, $this->startsThread, $this->files,
            $this->typed(),
        );
    }

    /**
     * The text as the person sent it, before routing took an agent's name off it.
     */
    public function typed(): string
    {
        return $this->typedText ?? $this->text;
    }
}
