<?php

namespace App\Services\Channels\Email;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelAdapter;
use App\Mail\Agents\AgentEmailReply;
use App\Models\Channels\ChannelConversation;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\InboundMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;

/**
 * Agents over email: each reply is a plain-text email from the agent's own
 * address, threaded under the message it answers. Nothing can be clicked or
 * edited, so approvals link to the app and question options are listed for
 * the person to reply with. Mail from anyone who isn't a member is dropped
 * without a reply.
 *
 * A conversation's `context` holds `reply_to`, `subject`, `in_reply_to`,
 * `references`, `from_address` (the agent's) and `from_name`.
 */
class EmailAdapter implements ChannelAdapter
{
    public function channel(): Channel
    {
        return Channel::Email;
    }

    public function canEdit(): bool
    {
        return false;
    }

    public function canShowButtons(): bool
    {
        return false;
    }

    public function answersStrangers(): bool
    {
        return false;
    }

    /**
     * The sender is their address, already checked (SPF or DKIM) before the
     * message got here.
     */
    public function sender(Model $connection, string $externalUserId): array
    {
        return ['email' => $externalUserId, 'name' => null];
    }

    public function accountLinkUrl(InboundMessage $message): ?string
    {
        return null;
    }

    public function acknowledge(InboundMessage $message): void
    {
        // Email has nothing to mark a message with.
    }

    public function threadHistory(InboundMessage $message): array
    {
        return [];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->send($message->context, $reply);
    }

    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        return $this->send($conversation->context ?? [], $reply);
    }

    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        throw new LogicException('A sent email can\'t be edited.');
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return string the reply's Message-ID
     */
    private function send(array $context, ChannelReply $reply): string
    {
        $fromAddress = (string) ($context['from_address'] ?? '');
        $messageId = Str::uuid()->toString().'@'.(Str::after($fromAddress, '@') ?: 'localhost');

        if (blank($context['reply_to'] ?? null) || $fromAddress === '') {
            throw new LogicException('An email reply needs the sender and the agent\'s address.');
        }

        Mail::to((string) $context['reply_to'])->send(new AgentEmailReply(
            fromAddress: $fromAddress,
            fromName: (string) ($context['from_name'] ?? $fromAddress),
            originalSubject: (string) ($context['subject'] ?? ''),
            body: $this->body($reply),
            footer: $reply->footer,
            inReplyTo: $context['in_reply_to'] ?? null,
            references: $context['references'] ?? null,
            messageId: $messageId,
        ));

        return "<{$messageId}>";
    }

    /**
     * The reply as text, with what Slack would show as buttons spelled out.
     */
    private function body(ChannelReply $reply): string
    {
        $lines = [trim($reply->text)];

        if ($reply->approvals !== null && $reply->approvals->isNotEmpty()) {
            $lines[] = $reply->approvals->map(fn ($action): string => "- {$action->tool_name}")->implode("\n");
        }

        if ($reply->question !== null && $reply->question['options'] !== []) {
            $lines[] = 'Reply with one of: '.implode(', ', $reply->question['options']);
        }

        return implode("\n\n", array_filter($lines, fn (string $line): bool => $line !== ''));
    }
}
