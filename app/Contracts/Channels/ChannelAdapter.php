<?php

namespace App\Contracts\Channels;

use Agent1o1\Agents\Enums\Channel;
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
     * Whether a posted message can be edited later: a "working on it"
     * placeholder is only posted where the reply can replace it.
     */
    public function canEdit(): bool;

    /**
     * Whether a message can carry buttons (approve/reject, answers). Where
     * it can't, approvals link to the app and answers are replied in text.
     */
    public function canShowButtons(): bool;

    /**
     * Whether someone who isn't a member is told how to get access. Email
     * never is: replying to unknown senders would let anyone bounce mail
     * off the address.
     */
    public function answersStrangers(): bool;

    /**
     * The sender's verified email and display name, or null when the channel
     * doesn't know them.
     *
     * @return array{email: string|null, name: string|null}|null
     */
    public function sender(Model $connection, string $externalUserId): ?array;

    /**
     * Where someone the channel can't match by email links their account
     * here (`ChannelAccountLinks`), or null where matching is by email only.
     */
    public function accountLinkUrl(InboundMessage $message): ?string;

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
