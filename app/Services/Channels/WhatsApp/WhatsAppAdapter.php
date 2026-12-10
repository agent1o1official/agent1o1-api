<?php

namespace App\Services\Channels\WhatsApp;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Models\Agents\AgentAction;
use App\Models\Assistant\AssistantPhoneNumber;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\WhatsAppNumber;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Agents on WhatsApp, each on its own business number. Messages can't be
 * edited, so there is no placeholder: the person sees "typing…" until the
 * reply arrives. Up to three choices are reply buttons; more are a list.
 *
 * Who someone is: the phone number they verified in the app (for the
 * assistant's texting), else they link their account once from the chat.
 *
 * A conversation's `context` holds `to` (their WhatsApp id) and the
 * `last_message_id` it answers.
 */
class WhatsAppAdapter implements ChannelAdapter, DownloadsFiles
{
    /** A long reply is split into messages this long, under WhatsApp's 4,096. */
    private const int PART_CHARS = 4000;

    /**
     * WhatsApp's limits: three reply buttons of 20 characters, list rows of 24.
     */
    private const int MAX_BUTTONS = 3;

    private const int MAX_ROWS = 10;

    public function __construct(
        private readonly WhatsAppApi $whatsapp,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ButtonIds $buttonIds,
        private readonly ChannelAccountLinks $links,
    ) {}

    public function channel(): Channel
    {
        return Channel::Whatsapp;
    }

    public function canEdit(): bool
    {
        return false;
    }

    public function canShowButtons(): bool
    {
        return true;
    }

    public function answersStrangers(): bool
    {
        return true;
    }

    /**
     * The member who verified this phone number in the app, by their email.
     */
    public function sender(Model $connection, string $externalUserId): ?array
    {
        $owner = AssistantPhoneNumber::query()
            ->where('phone', '+'.ltrim($externalUserId, '+'))
            ->whereNotNull('verified_at')
            ->with('user')
            ->first()
            ?->user;

        return $owner === null ? null : ['email' => $owner->email, 'name' => $owner->name];
    }

    /**
     * Every WhatsApp chat is one person and the business: safe to link from.
     */
    public function accountLinkUrl(InboundMessage $message): ?string
    {
        return $this->links->url(Channel::Whatsapp, $this->number($message->connection), $message->externalUserId, $message->context['sender_name'] ?? null);
    }

    public function acknowledge(InboundMessage $message): void
    {
        try {
            $this->whatsapp->markReadAndTyping($this->number($message->connection), $message->messageRef);
        } catch (\Throwable) {
            // Best effort.
        }
    }

    public function threadHistory(InboundMessage $message): array
    {
        return [];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->send($this->number($message->connection), $message->context['to'], $reply, $message->messageRef);
    }

    /**
     * Replies are free-form within 24 hours of the person's last message;
     * after that only an approved template can reach them, so the reply
     * goes as the number's template when it has one.
     */
    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        $number = $this->number($conversation->connection);
        $to = (string) ($conversation->context ?? [])['to'];
        $hasTemplate = filled($number->template_name);

        if ($hasTemplate && $conversation->last_inbound_at !== null && $conversation->last_inbound_at->lt(now()->subDay())) {
            return $this->whatsapp->sendTemplate($number, $to, $this->plain($reply));
        }

        try {
            return $this->send($number, $to, $reply);
        } catch (ChannelApiException $e) {
            if (! $hasTemplate || $e->error !== WhatsAppApi::OUTSIDE_WINDOW) {
                throw $e;
            }

            return $this->whatsapp->sendTemplate($number, $to, $this->plain($reply));
        }
    }

    public function download(Model $connection, ChannelFile $file): string
    {
        return $this->whatsapp->downloadMedia($this->number($connection), $file->ref, (int) config('artifacts.max_upload_kilobytes') * 1024);
    }

    private function plain(ChannelReply $reply): string
    {
        return $reply->footer === null ? $reply->text : "{$reply->text} {$reply->footer}";
    }

    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $this->post($conversation, $reply);
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        return null;
    }

    /**
     * Sends the reply as text, in as many messages as it needs, then its
     * choices as an interactive message. Interactive messages carry 1,024
     * characters, so text longer than that goes first on its own.
     *
     * @return string the last message's id
     */
    private function send(WhatsAppNumber $number, string $to, ChannelReply $reply, ?string $replyTo = null): string
    {
        $text = $reply->footer === null ? $reply->text : "{$reply->text}\n\n_{$reply->footer}_";
        $choices = $this->choices($reply);
        $messages = [];

        if ($choices === [] || mb_strlen($text) > 1000) {
            foreach (ChannelText::parts($text, self::PART_CHARS) as $index => $part) {
                $messages[] = [['type' => 'text', 'text' => ['body' => $part, 'preview_url' => false]], $index === 0 ? $replyTo : null];
            }

            $text = 'Choose:';
        }

        if ($choices !== []) {
            $messages[] = [['type' => 'interactive', 'interactive' => $this->interactive($text, $choices)], null];
        }

        return (string) $reply->sentParts()->each(
            $messages,
            fn (array $message): string => $this->whatsapp->send($number, $to, $message[0], $message[1]),
        );
    }

    /**
     * Reply buttons for up to three choices, else a list.
     *
     * @param  list<array{id: string, title: string}>  $choices
     * @return array<string, mixed>
     */
    private function interactive(string $text, array $choices): array
    {
        return count($choices) <= self::MAX_BUTTONS
            ? ['type' => 'button', 'body' => ['text' => $text], 'action' => ['buttons' => array_map(
                fn (array $choice): array => ['type' => 'reply', 'reply' => ['id' => $choice['id'], 'title' => Str::limit($choice['title'], 17)]],
                $choices,
            )]]
            : ['type' => 'list', 'body' => ['text' => $text], 'action' => ['button' => 'Choose', 'sections' => [['title' => 'Options', 'rows' => array_map(
                fn (array $choice): array => ['id' => $choice['id'], 'title' => Str::limit($choice['title'], 21)],
                array_slice($choices, 0, self::MAX_ROWS),
            )]]]];
    }

    /**
     * @return list<array{id: string, title: string}>
     */
    private function choices(ChannelReply $reply): array
    {
        $choices = [];

        foreach ($reply->approvals ?? [] as $action) {
            /** @var AgentAction $action */
            if (! $action->hasNamedApprovers()) {
                $choices[] = ['id' => $this->buttonIds->for($this->approvalLinks->value($action, ChatApprovalLinks::APPROVE), 'wa'), 'title' => 'Approve'];
                $choices[] = ['id' => $this->buttonIds->for($this->approvalLinks->value($action, ChatApprovalLinks::REJECT), 'wa'), 'title' => 'Reject'];
            }
        }

        foreach ($reply->question['options'] ?? [] as $option) {
            $choices[] = ['id' => $this->buttonIds->for($this->sealed->seal(['kind' => 'answer', 'action_id' => (string) $reply->question['action_id'], 'answer' => $option]), 'wa'), 'title' => $option];
        }

        foreach ($reply->choices as $choice) {
            $choices[] = ['id' => $this->buttonIds->for($choice['value'], 'wa'), 'title' => $choice['label']];
        }

        return $choices;
    }

    private function number(Model $connection): WhatsAppNumber
    {
        if (! $connection instanceof WhatsAppNumber) {
            throw new InvalidArgumentException('WhatsApp messages need a WhatsApp number.');
        }

        return $connection;
    }
}
