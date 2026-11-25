<?php

namespace App\Contracts\Channels;

use App\Enums\Channels\Channel;
use App\Models\Channels\ChannelConversation;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\InboundMessage;
use Illuminate\Database\Eloquent\Model;

/**
 * What a channel (Slack, and later email, Teams, …) does for the shared
 * pipeline: who a sender is, and how a reply is posted, updated or
 * acknowledged there. Routing, conversations, turns and the outbox are the
 * same for every channel; see `App\Services\Channels\ChannelInbox`.
 */
interface ChannelAdapter
{
    public function channel(): Channel;

    /**
     * The sender's verified email and display name, or null when the channel
     * doesn't know them.
     *
     * @return array{email: string|null, name: string|null}|null
     */
    public function sender(Model $connection, string $externalUserId): ?array;

    /**
     * Marks a message as picked up (Slack: a reaction), best effort.
     */
    public function acknowledge(InboundMessage $message): void;

    /**
     * Earlier messages in the thread, oldest first, when an agent is asked
     * to join a thread already under way. Empty when there are none.
     *
     * @return list<array{author: string, text: string}>
     */
    public function threadHistory(InboundMessage $message): array;

    /**
     * Replies to a message that has no conversation yet (an unknown sender,
     * an agent picker).
     */
    public function respond(InboundMessage $message, ChannelReply $reply): string;

    /**
     * Posts into a conversation's thread; returns the channel's message id.
     */
    public function post(ChannelConversation $conversation, ChannelReply $reply): string;

    /**
     * Replaces a message posted earlier (a "working on it" placeholder).
     */
    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void;

    /**
     * Where the conversation is on the channel, for "Open in Slack" links.
     */
    public function permalink(ChannelConversation $conversation): ?string;
}
