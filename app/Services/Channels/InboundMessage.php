<?php

namespace App\Services\Channels;

use App\Enums\Channels\Channel;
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
     * @param  array<string, string>  $context
     * @param  list<ChannelFile>  $files  sent with the message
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
    ) {}

    public function withText(string $text): self
    {
        return new self(
            $this->channel, $this->connection, $this->eventId, $this->externalUserId, $this->place,
            $this->threadKey, $this->messageRef, $text, $this->context, $this->isDirect, $this->startsThread, $this->files,
        );
    }
}
